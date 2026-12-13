"""La date de rupture doit etre juste, et prudente quand on ne sait pas."""

from __future__ import annotations

import sys
from datetime import date
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

import stocks  # noqa: E402

AUJOURDHUI = date(2026, 12, 13)


def test_une_consommation_reguliere_donne_la_bonne_date():
    """Dix kilos par jour, cent kilos en stock : dix jours."""
    consommations = [
        {"date": f"2026-12-{jour:02d}", "quantite": 10.0} for jour in range(4, 14)
    ]

    [resultat] = stocks.prevoir(
        [{"intrant_id": 1, "quantite_disponible": 100.0, "consommations": consommations}],
        aujourdhui=AUJOURDHUI,
    )

    assert abs(resultat["consommation_quotidienne"] - 10.0) < 0.01
    assert resultat["jours_restants"] == 10
    assert resultat["date_rupture"] == "2026-12-23"


def test_le_rythme_se_calcule_sur_les_jours_ecoules_et_non_sur_les_sorties():
    """Une ration servie tous les trois jours n'est pas une ration par jour.

    C'est l'erreur qui donnerait un rythme trois fois trop eleve, donc une
    rupture annoncee trois fois trop tot, donc des commandes inutiles.
    """
    consommations = [
        {"date": "2026-12-04", "quantite": 30.0},
        {"date": "2026-12-07", "quantite": 30.0},
        {"date": "2026-12-10", "quantite": 30.0},
        {"date": "2026-12-13", "quantite": 30.0},
    ]

    rythme = stocks.consommation_quotidienne(consommations, AUJOURDHUI)

    assert 11 < rythme < 13, f"Rythme de {rythme:.2f} : 120 unites sur 10 jours font 12 par jour."


def test_une_semaine_sans_sortie_fait_baisser_le_rythme():
    """L'arret de consommation doit repousser la rupture, pas l'ignorer."""
    consommations = [{"date": "2026-12-01", "quantite": 50.0}]

    rythme_recent = stocks.consommation_quotidienne(consommations, date(2026, 12, 5))
    rythme_ancien = stocks.consommation_quotidienne(consommations, date(2026, 12, 30))

    assert rythme_ancien < rythme_recent


def test_un_intrant_non_consomme_n_a_pas_de_date_de_rupture():
    [resultat] = stocks.prevoir(
        [{"intrant_id": 2, "quantite_disponible": 40.0, "consommations": []}],
        aujourdhui=AUJOURDHUI,
    )

    assert resultat["jours_restants"] is None
    assert resultat["date_rupture"] is None


def test_un_historique_d_un_seul_jour_n_autorise_aucune_extrapolation():
    """Deux sorties le meme jour ne font pas un rythme."""
    consommations = [
        {"date": "2026-12-13", "quantite": 10.0},
        {"date": "2026-12-13", "quantite": 15.0},
    ]

    assert stocks.consommation_quotidienne(consommations, AUJOURDHUI) == 0.0


def test_un_stock_vide_rompt_aujourd_hui():
    consommations = [
        {"date": f"2026-12-{jour:02d}", "quantite": 10.0} for jour in range(4, 14)
    ]

    [resultat] = stocks.prevoir(
        [{"intrant_id": 3, "quantite_disponible": 0.0, "consommations": consommations}],
        aujourdhui=AUJOURDHUI,
    )

    assert resultat["jours_restants"] == 0
    assert resultat["date_rupture"] == AUJOURDHUI.isoformat()


def test_le_score_monte_quand_la_rupture_approche():
    consommations = [
        {"date": f"2026-12-{jour:02d}", "quantite": 10.0} for jour in range(4, 14)
    ]

    proche, lointain = stocks.prevoir(
        [
            {"intrant_id": 1, "quantite_disponible": 30.0, "consommations": consommations},
            {"intrant_id": 2, "quantite_disponible": 250.0, "consommations": consommations},
        ],
        horizon_jours=30,
        aujourdhui=AUJOURDHUI,
    )

    assert proche["score"] > lointain["score"], "Les alertes doivent pouvoir se trier par urgence."
