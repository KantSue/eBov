"""Le modele doit apprendre quelque chose, et le prouver honnetement."""

from __future__ import annotations

import sys
from pathlib import Path

import numpy as np

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

import donnees  # noqa: E402
import modele  # noqa: E402


def jeu(vaches: int = 60, jours: int = 220):
    return donnees.caracteristiques(donnees.generer(
        donnees.Reglages(nombre_vaches=vaches, jours=jours)
    ))


def test_la_separation_se_fait_par_animal_et_non_par_ligne():
    """Separer les lignes au hasard gonflerait le score sans rien apprendre.

    Les traites d'une meme vache se ressemblent beaucoup : si certaines
    servaient a l'apprentissage et d'autres au test, le modele
    reconnaitrait l'animal au lieu d'apprendre une courbe de lactation.
    """
    cadre = jeu(40, 150)
    apprentissage, test = modele.separer(cadre)

    communs = set(apprentissage["bovin_id"]) & set(test["bovin_id"])

    assert communs == set(), "Aucune vache ne doit figurer des deux cotes."
    assert len(apprentissage) > len(test), "L'apprentissage doit rester majoritaire."


def test_le_modele_fait_nettement_mieux_que_la_moyenne_du_troupeau():
    """La moyenne du troupeau est le point de comparaison minimal.

    Un modele qui ne la battrait pas serait inutile : autant afficher la
    moyenne, qui ne demande aucun entrainement.
    """
    cadre = jeu()
    pipeline, qualite = modele.entrainer(cadre)

    _, test = modele.separer(cadre)
    erreur_moyenne_naive = float(np.mean(np.abs(test["litres"] - cadre["litres"].mean())))

    assert qualite.mae < erreur_moyenne_naive * 0.6, (
        f"MAE du modele {qualite.mae:.2f} L contre {erreur_moyenne_naive:.2f} L "
        "pour la moyenne du troupeau : l'ecart est trop faible."
    )
    assert qualite.r2 > 0.6, f"R2 de {qualite.r2:.2f} : le modele n'explique pas assez."


def test_les_previsions_restent_dans_des_volumes_possibles():
    cadre = jeu(40, 150)
    pipeline, _ = modele.entrainer(cadre)

    colonnes = modele.VARIABLES_CATEGORIELLES + modele.VARIABLES_NUMERIQUES
    prevu = pipeline.predict(cadre[colonnes])

    assert prevu.min() > -1, "Une prevision negative n'a aucun sens."
    assert prevu.max() < 50, "Aucune vache ne donne 50 litres par jour."


def test_l_historique_en_deux_traites_est_totalise_par_jour():
    """Laravel envoie le matin et le soir separement.

    Oublier de les additionner diviserait la moyenne recente par deux, et
    le modele previendrait la moitie de la production reelle : une erreur
    silencieuse, car le chiffre resterait plausible.
    """
    animal = {
        "race": "Holstein",
        "age_mois": 48,
        "rang_lactation": 3,
        "historique": [
            {"date": "2026-12-10", "moment": "matin", "litres": 8.0},
            {"date": "2026-12-10", "moment": "soir", "litres": 6.0},
            {"date": "2026-12-11", "moment": "matin", "litres": 8.5},
            {"date": "2026-12-11", "moment": "soir", "litres": 6.5},
        ],
    }

    entree = modele.preparer_entree(animal, jours_lactation=80)

    assert abs(float(entree.loc[0, "moyenne_3j"]) - 14.5) < 1e-6, (
        "Les deux traites d'une journee doivent etre additionnees."
    )


def test_un_animal_sans_historique_ne_fait_pas_tomber_la_preparation():
    entree = modele.preparer_entree({"race": None, "historique": []}, jours_lactation=60)

    assert float(entree.loc[0, "moyenne_7j"]) == 0.0
    assert entree.loc[0, "race"] == "Croisee", "Une race absente doit recevoir un defaut."


def test_le_modele_absent_ne_leve_pas_d_exception(monkeypatch, tmp_path):
    """Le service doit pouvoir demarrer avant le premier entrainement."""
    monkeypatch.setattr(modele, "CHEMIN_MODELE", tmp_path / "absent.joblib")
    monkeypatch.setattr(modele, "CHEMIN_METADONNEES", tmp_path / "absent.json")

    pipeline, version = modele.charger()

    assert pipeline is None
    assert version is None
