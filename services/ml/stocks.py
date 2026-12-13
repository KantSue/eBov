"""Prevision des ruptures de stock.

On estime un rythme de consommation, puis on divise le stock restant par
ce rythme. Rien de plus : la consommation d'aliment d'un troupeau est
proportionnelle a son effectif, donc regulierement lineaire, et un modele
plus souple se mettrait a suivre les a-coups des livraisons au lieu de la
tendance de fond.

Le point delicat est le denominateur. Compter les sorties ne marche pas :
une ration servie tous les trois jours donnerait un rythme trois fois trop
eleve. Ce qu'il faut, c'est la duree reellement ecoulee, du premier
mouvement a aujourd'hui. Une semaine sans sortie compte ainsi comme une
semaine de faible consommation, et non comme une absence de donnee.

Deux garde-fous : une consommation nulle ne produit aucune date de rupture,
et une seule journee d'historique n'autorise aucune extrapolation.
"""

from __future__ import annotations

from datetime import date, datetime, timedelta

# En dessous, l'historique est trop court pour qu'une tendance veuille dire
# quelque chose : deux sorties le meme jour ne font pas un rythme.
JOURS_MINIMUM = 3


def _en_date(valeur: str) -> date:
    return datetime.strptime(str(valeur)[:10], "%Y-%m-%d").date()


def consommation_quotidienne(consommations: list[dict],
                             aujourdhui: date | None = None) -> float:
    """Rythme moyen de consommation, en unites par jour.

    Renvoie 0 quand l'historique est trop court ou vide : mieux vaut ne rien
    annoncer qu'annoncer une date de rupture tiree d'un seul mouvement.
    """
    if not consommations:
        return 0.0

    aujourdhui = aujourdhui or date.today()

    jours = [_en_date(c["date"]) for c in consommations]
    total = sum(float(c.get("quantite") or 0.0) for c in consommations)

    if total <= 0.0:
        return 0.0

    premier = min(jours)
    dernier = max(max(jours), aujourdhui)
    etendue = (dernier - premier).days + 1

    if etendue < JOURS_MINIMUM:
        return 0.0

    return total / etendue


def prevoir(intrants: list[dict], horizon_jours: int = 30,
            aujourdhui: date | None = None) -> list[dict]:
    aujourdhui = aujourdhui or date.today()
    resultats: list[dict] = []

    for intrant in intrants:
        disponible = float(intrant.get("quantite_disponible") or 0.0)
        par_jour = consommation_quotidienne(intrant.get("consommations") or [], aujourdhui)

        if par_jour <= 0.0:
            resultats.append({
                "intrant_id": intrant.get("intrant_id"),
                "nom": intrant.get("nom"),
                "consommation_quotidienne": 0.0,
                "jours_restants": None,
                "date_rupture": None,
                "score": None,
            })
            continue

        jours = int(max(0.0, disponible // par_jour))
        rupture = aujourdhui + timedelta(days=jours)

        resultats.append({
            "intrant_id": intrant.get("intrant_id"),
            "nom": intrant.get("nom"),
            "consommation_quotidienne": round(par_jour, 3),
            "jours_restants": jours,
            "date_rupture": rupture.isoformat(),
            # Plus la rupture est proche, plus le score monte : c'est ce qui
            # permet de trier les alertes par urgence plutot que par nom.
            "score": round(max(0.0, 1 - jours / horizon_jours), 4) if horizon_jours > 0 else None,
        })

    return resultats
