"""Entraine le modele de prevision et l'enregistre sur disque.

    python entrainer.py                 # jeu simule par defaut
    python entrainer.py --vaches 200 --jours 400

Le modele est versionne par la date et la taille du jeu d'apprentissage.
Laravel range cette version avec chaque prevision : comparer deux
previsions sans savoir de quel modele elles viennent n'aurait pas de sens,
et c'est aussi ce qui permet de juger apres coup si une mise a jour a
ameliore quelque chose.
"""

from __future__ import annotations

import argparse
from datetime import date

import donnees
import modele


def principal() -> None:
    analyseur = argparse.ArgumentParser(description="Entrainement du modele de production laitiere.")
    analyseur.add_argument("--vaches", type=int, default=150, help="Nombre de vaches simulees.")
    analyseur.add_argument("--jours", type=int, default=360, help="Nombre de jours simules.")
    analyseur.add_argument("--graine", type=int, default=20261213, help="Graine aleatoire.")
    arguments = analyseur.parse_args()

    reglages = donnees.Reglages(
        nombre_vaches=arguments.vaches,
        jours=arguments.jours,
        graine=arguments.graine,
    )

    print(f"Generation du jeu simule : {arguments.vaches} vaches sur {arguments.jours} jours...")
    brut = donnees.generer(reglages)
    cadre = donnees.caracteristiques(brut)
    print(f"  {len(cadre)} lignes exploitables, {int(brut['episode_sanitaire'].sum())} jours d'episode sanitaire.")

    print("Entrainement...")
    pipeline, qualite = modele.entrainer(cadre)

    version = f"production-{date.today().isoformat()}-{qualite.lignes_entrainement}"
    modele.enregistrer(pipeline, qualite, version)

    print(f"Modele enregistre : {modele.CHEMIN_MODELE}")
    print(f"  version : {version}")
    for cle, valeur in qualite.en_dictionnaire().items():
        print(f"  {cle} : {valeur}")
    print()
    print("L'erreur moyenne est en litres par vache et par jour : c'est elle")
    print("qui dit si une baisse signalee est reelle ou dans le bruit du modele.")


if __name__ == "__main__":
    principal()
