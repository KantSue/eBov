"""Le jeu simule doit avoir la forme d'un vrai troupeau laitier.

Un dataset invente peut tres bien entrainer un modele qui semble excellent
et ne vaut rien : il suffit qu'il ne ressemble a rien. Ces tests verifient
donc les proprietes que la zootechnie impose, pas la valeur des chiffres.
"""

from __future__ import annotations

import sys
from pathlib import Path

import numpy as np

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

import donnees  # noqa: E402


def test_la_courbe_de_lactation_a_un_pic_puis_decroit():
    jours = np.arange(1, 321)
    courbe = donnees.courbe_wood(jours)

    pic = int(np.argmax(courbe)) + 1

    assert 40 <= pic <= 90, f"Le pic de lactation doit tomber vers le 60e jour, pas le {pic}e."
    assert courbe[-1] < courbe[pic - 1], "La production doit decroitre apres le pic."
    assert courbe[0] < courbe[pic - 1], "La production doit monter avant le pic."


def test_le_jeu_simule_reste_dans_des_volumes_plausibles():
    cadre = donnees.generer(donnees.Reglages(nombre_vaches=40, jours=200))

    assert (cadre["litres"] >= 0).all(), "Une traite negative n'existe pas."
    assert cadre["litres"].max() < 45, "Aucune vache ne depasse 45 litres par jour."
    assert 8 < cadre["litres"].mean() < 25, "La moyenne du troupeau doit rester realiste."


def test_un_zebu_produit_moins_qu_une_holstein():
    cadre = donnees.generer(donnees.Reglages(nombre_vaches=120, jours=200))
    moyennes = cadre.groupby("race")["litres"].mean()

    assert moyennes["Zebu malgache"] < moyennes["Holstein"], (
        "Le potentiel de race doit se retrouver dans les volumes."
    )


def test_les_primipares_produisent_moins_que_les_multipares():
    cadre = donnees.generer(donnees.Reglages(nombre_vaches=150, jours=200))
    moyennes = cadre.groupby("rang_lactation")["litres"].mean()

    assert moyennes[1] < moyennes[3], "Une primipare produit moins qu'une vache a son 3e rang."


def test_des_episodes_sanitaires_sont_presents_et_font_baisser_la_production():
    cadre = donnees.generer(donnees.Reglages(nombre_vaches=60, jours=250))

    assert cadre["episode_sanitaire"].any(), "Sans episode, le detecteur n'a rien a apprendre."

    pendant = cadre[cadre["episode_sanitaire"]]["litres"].mean()
    hors = cadre[~cadre["episode_sanitaire"]]["litres"].mean()

    assert pendant < hors, "Un episode sanitaire doit faire baisser la production."


def test_aucune_vache_ne_depasse_320_jours_de_lactation():
    cadre = donnees.generer(donnees.Reglages(nombre_vaches=30, jours=360))

    assert cadre["jours_lactation"].max() <= 320, "Au-dela, la vache est tarie."


def test_les_moyennes_glissantes_ne_lisent_pas_le_jour_a_predire():
    """La fuite de donnees est le piege classique d'une serie temporelle.

    Si la moyenne des sept derniers jours incluait le jour courant, le
    modele retrouverait la reponse dans la question : son score serait
    excellent a l'entrainement et sans valeur en production.
    """
    cadre = donnees.generer(donnees.Reglages(nombre_vaches=5, jours=60))
    avec = donnees.caracteristiques(cadre)

    une_vache = avec[avec["bovin_id"] == avec["bovin_id"].iloc[0]].sort_values("jour")
    ligne = une_vache.iloc[10]

    precedents = une_vache[une_vache["jour"] < ligne["jour"]]["litres"].tail(7)
    attendu = precedents.mean()

    assert abs(ligne["moyenne_7j"] - attendu) < 1e-6, (
        "moyenne_7j doit etre calculee sur les jours anterieurs uniquement."
    )
