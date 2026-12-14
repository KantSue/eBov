"""Le classement doit designer les bonnes vaches, pas les mal placees.

Se tromper ici coute cher dans les deux sens : reformer une vache
correcte, ou garder une bete qui mange sa propre marge pendant une
lactation entiere.
"""

from __future__ import annotations

import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

import rentabilite  # noqa: E402

PRIX_LITRE = 1550.0
JOURS = 90


def vache(bovin_id: int, litres_par_jour: float, *, jours_lactation: int = 120,
          race: str = "Holstein", rang: int = 3, cout_soins: float = 0.0,
          litres_ecartes: float = 0.0) -> dict:
    return {
        "bovin_id": bovin_id,
        "numero_boucle": f"MG-{bovin_id:03d}",
        "race": race,
        "rang_lactation": rang,
        "jours_lactation": jours_lactation,
        "jours_en_production": JOURS,
        "litres_collectables": litres_par_jour * JOURS,
        "litres_ecartes": litres_ecartes,
        "cout_soins": cout_soins,
        "cout_alimentation": 180_000.0,
        "amortissement": 30_000.0,
    }


def test_une_vache_qui_tient_sa_courbe_a_une_efficacite_proche_de_un():
    attendu = rentabilite.production_attendue(120, "Holstein", 3)
    resultat = rentabilite.indicateurs(vache(1, attendu), PRIX_LITRE, JOURS)

    assert 0.95 < resultat["efficacite"] < 1.05, (
        f"Efficacite de {resultat['efficacite']} alors que la vache produit pile l'attendu."
    )


def test_le_stade_de_lactation_est_pris_en_compte():
    """Le piege central : une vache en fin de lactation produit peu, et ce
    n'est pas un probleme economique. La comparer en litres bruts a une
    vache au pic la condamnerait a tort."""
    pic = rentabilite.production_attendue(60, "Holstein", 3)
    fin = rentabilite.production_attendue(290, "Holstein", 3)

    assert fin < pic, "La production attendue doit baisser en fin de lactation."

    # Les deux tiennent leur courbe : les deux doivent etre jugees correctes.
    au_pic = rentabilite.indicateurs(vache(1, pic, jours_lactation=60), PRIX_LITRE, JOURS)
    en_fin = rentabilite.indicateurs(vache(2, fin, jours_lactation=290), PRIX_LITRE, JOURS)

    assert abs(au_pic["efficacite"] - en_fin["efficacite"]) < 0.1, (
        "Deux vaches qui tiennent leur courbe doivent etre jugees pareil, "
        "quel que soit leur stade."
    )
    assert en_fin["litres_par_jour"] < au_pic["litres_par_jour"], (
        "En litres bruts, la vache en fin de lactation produit bien moins."
    )


def test_un_zebu_n_est_pas_juge_a_l_aune_d_une_holstein():
    attendu_zebu = rentabilite.production_attendue(120, "Zebu malgache", 3)
    resultat = rentabilite.indicateurs(
        vache(1, attendu_zebu, race="Zebu malgache"), PRIX_LITRE, JOURS
    )

    assert resultat["efficacite"] > 0.9, (
        "Un zebu qui tient sa propre courbe ne doit pas etre signale."
    )


def test_la_marge_tient_compte_des_soins_et_de_l_amortissement():
    sans_soin = rentabilite.indicateurs(vache(1, 15.0), PRIX_LITRE, JOURS)
    avec_soin = rentabilite.indicateurs(vache(2, 15.0, cout_soins=500_000.0), PRIX_LITRE, JOURS)

    assert avec_soin["marge"] < sans_soin["marge"]
    assert abs((sans_soin["marge"] - avec_soin["marge"]) - 500_000.0) < 1.0


def test_une_vache_a_marge_negative_est_signalee_avec_son_motif():
    troupeau = [vache(i, 16.0) for i in range(1, 10)]
    # Celle-ci coute plus qu'elle ne rapporte.
    troupeau.append(vache(10, 2.0, cout_soins=900_000.0))

    resultat = rentabilite.analyser(troupeau, PRIX_LITRE, JOURS)
    pire = resultat["predictions"][0]

    assert pire["bovin_id"] == 10, "La vache a perte doit arriver en tete du classement."
    assert pire["marge"] < 0
    assert pire["a_surveiller"] is True
    assert "marge negative" in pire["motif"]


def test_le_lait_ecarte_apparait_dans_le_motif():
    troupeau = [vache(i, 16.0) for i in range(1, 10)]
    troupeau.append(vache(10, 6.0, litres_ecartes=600.0, cout_soins=300_000.0))

    resultat = rentabilite.analyser(troupeau, PRIX_LITRE, JOURS)
    pire = resultat["predictions"][0]

    assert pire["bovin_id"] == 10
    assert "ecarte" in pire["motif"]


def test_le_troupeau_est_decoupe_en_groupes_ordonnes():
    troupeau = (
        [vache(i, 20.0) for i in range(1, 6)]
        + [vache(i, 14.0) for i in range(6, 11)]
        + [vache(i, 5.0, cout_soins=200_000.0) for i in range(11, 16)]
    )

    resultat = rentabilite.analyser(troupeau, PRIX_LITRE, JOURS)

    assert resultat["methode"] == "kmeans"
    assert resultat["groupes"] >= 2

    segments = {p["bovin_id"]: p["segment"] for p in resultat["predictions"]}

    assert segments[13] == "a_surveiller", "Les faibles doivent tomber dans le groupe faible."
    assert segments[3] == "rentable", "Les fortes doivent tomber dans le groupe fort."


def test_le_classement_va_de_la_moins_rentable_a_la_meilleure():
    troupeau = [vache(i, 6.0 + i) for i in range(1, 11)]

    predictions = rentabilite.analyser(troupeau, PRIX_LITRE, JOURS)["predictions"]

    marges = [p["marge_par_jour"] for p in predictions]

    assert marges == sorted(marges), "Le rang 1 doit etre la vache la moins rentable."
    assert predictions[0]["score"] == 1.0
    assert predictions[-1]["score"] == 0.0


def test_un_petit_troupeau_est_classe_sans_pretendre_segmenter():
    """Decouper quatre vaches en trois groupes n'aurait aucun sens.

    Le service le dit par la cle methode, au lieu de faire passer un simple
    tri pour un modele.
    """
    troupeau = [vache(i, 5.0 + i * 3) for i in range(1, 5)]

    resultat = rentabilite.analyser(troupeau, PRIX_LITRE, JOURS)

    assert resultat["methode"] == "classement"
    assert resultat["groupes"] == 0
    assert len(resultat["predictions"]) == 4


def test_un_troupeau_vide_ne_fait_pas_tomber_le_service():
    resultat = rentabilite.analyser([], PRIX_LITRE, JOURS)

    assert resultat["predictions"] == []
    assert resultat["methode"] == "aucune"


def test_une_vache_sans_production_ne_divise_pas_par_zero():
    troupeau = [vache(i, 15.0) for i in range(1, 8)]
    troupeau.append(vache(8, 0.0, cout_soins=100_000.0))

    resultat = rentabilite.analyser(troupeau, PRIX_LITRE, JOURS)
    tarie = next(p for p in resultat["predictions"] if p["bovin_id"] == 8)

    assert tarie["cout_par_litre"] is None
    assert tarie["marge"] < 0


def test_le_resultat_est_stable_d_une_execution_a_l_autre():
    """Un classement qui change sans que les donnees changent serait
    ininterpretable : l'eleveur verrait ses vaches sauter de groupe."""
    troupeau = [vache(i, 5.0 + i * 1.5) for i in range(1, 13)]

    premier = rentabilite.analyser(troupeau, PRIX_LITRE, JOURS)["predictions"]
    second = rentabilite.analyser(troupeau, PRIX_LITRE, JOURS)["predictions"]

    assert [p["segment"] for p in premier] == [p["segment"] for p in second]
    assert [p["rang"] for p in premier] == [p["rang"] for p in second]
