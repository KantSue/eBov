"""Detection des baisses anormales de production.

Le principe est volontairement lisible : on compare ce qui a ete trait a ce
que le modele attendait, et on juge l'ecart relatif. Une vache qui donne
9 litres la ou on en attendait 15 a perdu 40 % : c'est souvent le premier
signe d'une mammite ou d'une boiterie, plusieurs jours avant qu'elle ne se
voie a l'oeil.

Un detecteur plus sophistique aurait un defaut redhibitoire ici : l'eleveur
doit comprendre pourquoi on lui signale une vache, sinon il cesse de
regarder les alertes. Le score renvoye est donc l'ecart relatif lui-meme,
et la gravite s'en deduit directement.

Les hausses ne declenchent rien. Une vache qui produit plus que prevu n'est
pas un probleme sanitaire, c'est une prevision trop basse.
"""

from __future__ import annotations

SEUIL_DEFAUT = 0.25
SEUIL_SEVERE = 0.40


def gravite(ecart: float, seuil: float = SEUIL_DEFAUT) -> str:
    if ecart >= SEUIL_SEVERE:
        return "severe"
    if ecart >= seuil:
        return "moderee"
    return "aucune"


def detecter(observations: list[dict], seuil: float = SEUIL_DEFAUT) -> list[dict]:
    """Juge chaque observation et renvoie le verdict de toutes.

    Les lignes normales sont renvoyees elles aussi, avec ``anomalie`` a
    faux : l'appelant garde ainsi la trace de ce qui a ete examine, et peut
    distinguer « rien d'anormal » de « pas analyse ».
    """
    resultats: list[dict] = []

    for observation in observations:
        attendus = float(observation.get("litres_attendus") or 0.0)
        observes = float(observation.get("litres") or 0.0)

        # Sans prevision, il n'y a rien a comparer : on ne devine pas.
        if attendus <= 0:
            resultats.append({
                "bovin_id": observation.get("bovin_id"),
                "date": observation.get("date"),
                "litres": observes,
                "litres_attendus": attendus,
                "ecart_relatif": None,
                "anomalie": False,
                "score": None,
                "gravite": "indeterminee",
            })
            continue

        ecart = (attendus - observes) / attendus
        est_anomalie = ecart >= seuil

        resultats.append({
            "bovin_id": observation.get("bovin_id"),
            "date": observation.get("date"),
            "litres": observes,
            "litres_attendus": attendus,
            "ecart_relatif": round(ecart, 4),
            "anomalie": bool(est_anomalie),
            "score": round(max(0.0, ecart), 4),
            "gravite": gravite(ecart, seuil),
        })

    return resultats
