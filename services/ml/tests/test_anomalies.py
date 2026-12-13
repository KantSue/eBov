"""Le detecteur doit signaler les vraies baisses, et seulement elles.

Une alerte de trop est pire qu'une alerte en moins : un eleveur qui recoit
cinq fausses alertes par jour cesse de les lire, et la sixieme, celle qui
comptait, passe inapercue.
"""

from __future__ import annotations

import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

import anomalies  # noqa: E402


def observation(litres: float, attendus: float, bovin_id: int = 1) -> dict:
    return {
        "bovin_id": bovin_id,
        "date": "2026-12-12",
        "litres": litres,
        "litres_attendus": attendus,
    }


def test_une_chute_de_quarante_pour_cent_est_signalee():
    [resultat] = anomalies.detecter([observation(9.0, 15.0)])

    assert resultat["anomalie"] is True
    assert resultat["gravite"] == "severe"
    assert abs(resultat["score"] - 0.4) < 1e-9


def test_une_variation_normale_n_est_pas_signalee():
    [resultat] = anomalies.detecter([observation(14.2, 15.0)])

    assert resultat["anomalie"] is False
    assert resultat["gravite"] == "aucune"


def test_une_production_superieure_a_la_prevision_n_est_pas_une_anomalie():
    """Une hausse n'est pas un probleme sanitaire, c'est une prevision basse."""
    [resultat] = anomalies.detecter([observation(21.0, 15.0)])

    assert resultat["anomalie"] is False
    assert resultat["score"] == 0.0


def test_sans_prevision_on_ne_devine_pas():
    [resultat] = anomalies.detecter([observation(5.0, 0.0)])

    assert resultat["anomalie"] is False
    assert resultat["score"] is None
    assert resultat["gravite"] == "indeterminee", (
        "Il faut distinguer « rien d'anormal » de « pas analysable »."
    )


def test_le_seuil_est_respecte_exactement():
    """Juste sous le seuil, rien ; juste au-dessus, une alerte."""
    juste_en_dessous = anomalies.detecter([observation(15.0 * 0.76, 15.0)], seuil=0.25)[0]
    juste_au_dessus = anomalies.detecter([observation(15.0 * 0.74, 15.0)], seuil=0.25)[0]

    assert juste_en_dessous["anomalie"] is False
    assert juste_au_dessus["anomalie"] is True


def test_un_seuil_plus_severe_signale_davantage():
    observations = [observation(12.0, 15.0)]

    assert anomalies.detecter(observations, seuil=0.25)[0]["anomalie"] is False
    assert anomalies.detecter(observations, seuil=0.15)[0]["anomalie"] is True


def test_toutes_les_lignes_examinees_sont_renvoyees():
    observations = [observation(9.0, 15.0, 1), observation(14.5, 15.0, 2)]

    resultats = anomalies.detecter(observations)

    assert len(resultats) == 2, "L'appelant doit savoir ce qui a ete examine."
    assert [r["bovin_id"] for r in resultats] == [1, 2]


def test_une_vache_tarie_qui_ne_donne_rien_est_signalee():
    """Zero litre alors qu'on en attendait quinze : le cas le plus grave."""
    [resultat] = anomalies.detecter([observation(0.0, 15.0)])

    assert resultat["anomalie"] is True
    assert resultat["score"] == 1.0
