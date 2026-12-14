"""Reperage des vaches peu rentables.

Deux etapes, et il faut les distinguer, car une seule des deux releve de
l'apprentissage automatique.

**La marge est un calcul, pas une prediction.** Recette du lait collectable
moins les couts imputables a l'animal : soins, part de la ration, et
amortissement du prix d'acquisition. Rien n'est appris la-dedans, et il
serait malhonnete de le presenter autrement.

**La segmentation du troupeau, elle, est apprise.** Un seuil fixe ne marche
pas : « moins de 300 Ar par jour = non rentable » depend du prix du lait, de
la saison et du troupeau lui-meme. Un k-moyennes sur les indicateurs
normalises decoupe le troupeau tel qu'il est, et repond a la vraie question
de l'eleveur : « parmi MES vaches, lesquelles sont les maillons faibles ? »

Le piege a eviter
-----------------
Comparer les marges brutes condamnerait toutes les vaches en debut ou en fin
de lactation, qui produisent peu pour une raison physiologique et non
economique. On rapporte donc la production de chaque vache a ce qu'on
attend d'elle **a son stade**, via la meme courbe de Wood que le reste du
service. Une vache a 280 jours de lactation qui tient sa courbe est bonne ;
une vache au pic qui produit 30 % sous l'attendu ne l'est pas, meme si elle
donne plus de litres que la premiere.
"""

from __future__ import annotations

import numpy as np

from donnees import RACES, RANGS, courbe_wood

# En dessous, un decoupage en groupes n'aurait aucun sens statistique : on
# se rabat sur un classement par marge, annonce comme tel.
TROUPEAU_MINIMUM = 6

# Noms des groupes, du plus faible au plus fort.
SEGMENTS = ["a_surveiller", "moyenne", "rentable"]

VARIABLES_SEGMENTATION = [
    "marge_par_jour",
    "efficacite",
    "cout_par_litre",
    "taux_lait_ecarte",
]


def production_attendue(jours_lactation: int, race: str | None, rang: int | None) -> float:
    """Litres attendus par jour pour une vache a ce stade de lactation."""
    facteur_race = RACES.get(race or "Croisee", RACES["Croisee"])
    facteur_rang = RANGS.get(int(rang or 1), 0.9)

    base = float(courbe_wood(np.array([max(1, jours_lactation)]))[0])

    return max(0.1, base * facteur_race * facteur_rang)


def indicateurs(vache: dict, prix_litre: float, jours_periode: int) -> dict:
    """Economie d'une vache sur la periode observee.

    ``jours_en_production`` compte les jours ou la vache a reellement ete
    traite. Diviser par la duree de la periode fausserait tout pour une
    vache tarie en cours de route : elle paraitrait deux fois moins
    performante qu'elle ne l'a ete.
    """
    litres = float(vache.get("litres_collectables") or 0.0)
    ecartes = float(vache.get("litres_ecartes") or 0.0)
    jours = int(vache.get("jours_en_production") or 0) or max(1, jours_periode)

    cout_soins = float(vache.get("cout_soins") or 0.0)
    cout_alimentation = float(vache.get("cout_alimentation") or 0.0)
    amortissement = float(vache.get("amortissement") or 0.0)

    recette = litres * prix_litre
    cout_total = cout_soins + cout_alimentation + amortissement
    marge = recette - cout_total

    litres_par_jour = litres / jours
    attendu = production_attendue(
        int(vache.get("jours_lactation") or 1),
        vache.get("race"),
        vache.get("rang_lactation"),
    )

    produit_total = litres + ecartes

    return {
        "bovin_id": vache.get("bovin_id"),
        "numero_boucle": vache.get("numero_boucle"),
        "jours_en_production": jours,
        "litres_collectables": round(litres, 2),
        "litres_par_jour": round(litres_par_jour, 2),
        "litres_attendus_par_jour": round(attendu, 2),
        # Au-dessus de 1, la vache depasse ce qu'on attend a son stade.
        "efficacite": round(litres_par_jour / attendu, 4),
        "recette": round(recette, 2),
        "cout_total": round(cout_total, 2),
        "cout_soins": round(cout_soins, 2),
        "marge": round(marge, 2),
        "marge_par_jour": round(marge / jours, 2),
        "cout_par_litre": round(cout_total / litres, 2) if litres > 0 else None,
        "taux_lait_ecarte": round(ecartes / produit_total, 4) if produit_total > 0 else 0.0,
    }


def _motif(ligne: dict, mediane_cout: float | None) -> str:
    """Pourquoi cette vache est signalee, en une phrase lisible.

    Une alerte sans explication ne sert a rien : l'eleveur doit pouvoir
    decider s'il reforme la bete, la soigne, ou s'il attend.
    """
    raisons: list[str] = []

    if ligne["efficacite"] < 0.75:
        manque = round((1 - ligne["efficacite"]) * 100)
        raisons.append(f"produit {manque} % sous l'attendu pour son stade de lactation")

    if ligne["marge"] < 0:
        raisons.append("marge negative sur la periode")

    if mediane_cout is not None and ligne["cout_par_litre"] is not None \
            and ligne["cout_par_litre"] > mediane_cout * 1.5:
        raisons.append("cout au litre bien au-dessus du troupeau")

    if ligne["taux_lait_ecarte"] > 0.10:
        part = round(ligne["taux_lait_ecarte"] * 100)
        raisons.append(f"{part} % de son lait ecarte")

    if not raisons:
        return "Rentabilite dans la moyenne du troupeau."

    return "Vache signalee : " + ", ".join(raisons) + "."


def _segmenter(lignes: list[dict]) -> tuple[list[int], int]:
    """Decoupe le troupeau en groupes par k-moyennes.

    Renvoie l'indice de segment de chaque vache, du plus faible au plus
    fort, et le nombre de groupes retenu. Les groupes sont reordonnes par
    marge moyenne croissante : sans cela, les numeros de groupe rendus par
    l'algorithme seraient arbitraires d'une execution a l'autre.
    """
    from sklearn.cluster import KMeans
    from sklearn.preprocessing import StandardScaler

    matrice = np.array([
        [
            ligne["marge_par_jour"],
            ligne["efficacite"],
            ligne["cout_par_litre"] if ligne["cout_par_litre"] is not None else 0.0,
            ligne["taux_lait_ecarte"],
        ]
        for ligne in lignes
    ], dtype=float)

    # Sans normalisation, la marge en ariary ecraserait l'efficacite, qui
    # vaut autour de 1 : le decoupage ne tiendrait plus qu'a une variable.
    normalisee = StandardScaler().fit_transform(matrice)

    # Le nombre de groupes ne peut pas depasser le nombre de profils
    # distincts : un troupeau dont dix vaches ont les memes indicateurs n'en
    # contient que deux, et demander trois groupes ferait echouer
    # l'algorithme a la convergence.
    profils_distincts = len(np.unique(normalisee, axis=0))
    groupes = min(len(SEGMENTS), max(2, len(lignes) // 3), profils_distincts)

    if groupes < 2:
        return [0] * len(lignes), 1

    kmeans = KMeans(n_clusters=groupes, n_init=10, random_state=20261213)
    etiquettes = kmeans.fit_predict(normalisee)

    marges_moyennes = {
        etiquette: float(np.mean([
            lignes[i]["marge_par_jour"] for i in range(len(lignes)) if etiquettes[i] == etiquette
        ]))
        for etiquette in set(etiquettes.tolist())
    }
    ordre = sorted(marges_moyennes, key=lambda e: marges_moyennes[e])
    rang_segment = {etiquette: position for position, etiquette in enumerate(ordre)}

    return [rang_segment[e] for e in etiquettes.tolist()], groupes


def analyser(vaches: list[dict], prix_litre: float, jours_periode: int = 90) -> dict:
    """Classe le troupeau et designe les vaches a surveiller.

    La reponse suit le contrat du service : une liste de previsions, chacune
    portant son score. Le score est l'urgence, de 0 a 1 : 1 pour la vache la
    moins rentable du troupeau.
    """
    if not vaches:
        return {"methode": "aucune", "groupes": 0, "predictions": []}

    lignes = [indicateurs(vache, prix_litre, jours_periode) for vache in vaches]

    couts = [ligne["cout_par_litre"] for ligne in lignes if ligne["cout_par_litre"] is not None]
    mediane_cout = float(np.median(couts)) if couts else None

    if len(lignes) >= TROUPEAU_MINIMUM:
        segments, groupes = _segmenter(lignes)
        methode = "kmeans"
    else:
        # Troupeau trop petit : on classe par marge, et on le dit, plutot
        # que de faire passer un tri pour un modele.
        ordre = sorted(range(len(lignes)), key=lambda i: lignes[i]["marge_par_jour"])
        segments = [0] * len(lignes)
        for position, index in enumerate(ordre):
            segments[index] = 0 if position < max(1, len(lignes) // 3) else 1
        groupes = 0
        methode = "classement"

    classement = sorted(range(len(lignes)), key=lambda i: lignes[i]["marge_par_jour"])
    rangs = {index: position + 1 for position, index in enumerate(classement)}
    dernier = max(1, len(lignes) - 1)

    predictions: list[dict] = []

    for index, ligne in enumerate(lignes):
        segment = SEGMENTS[min(segments[index], len(SEGMENTS) - 1)]
        a_surveiller = segment == "a_surveiller"

        predictions.append({
            **ligne,
            "segment": segment,
            "rang": rangs[index],
            "sur": len(lignes),
            # 1 pour la moins rentable, 0 pour la meilleure.
            "score": round(1 - (rangs[index] - 1) / dernier, 4),
            "a_surveiller": a_surveiller,
            "motif": _motif(ligne, mediane_cout) if a_surveiller
            else "Rentabilite dans la moyenne du troupeau.",
        })

    predictions.sort(key=lambda p: p["rang"])

    return {"methode": methode, "groupes": groupes, "predictions": predictions}
