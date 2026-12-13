"""Generation d'un jeu de donnees laitier simule.

L'exploitation reelle n'a pas encore d'historique : il faut bien que le
modele apprenne sur quelque chose. Plutot qu'un bruit aleatoire, on simule
ce que la zootechnie decrit, de facon que le modele apprenne des relations
qui existent vraiment dans un troupeau.

Trois effets sont reproduits :

* la courbe de lactation, par la fonction de Wood
  ``litres = a * t^b * exp(-c t)`` : montee rapide, pic vers le 50e au 70e
  jour, puis decroissance lente ;
* le rang de lactation : une primipare produit nettement moins qu'une vache
  a sa troisieme lactation ;
* la race : un zebu malgache et une Holstein ne donnent pas les memes
  volumes.

Un bruit journalier est ajoute, et quelques episodes de baisse brutale sont
glisses dans l'historique. Ces episodes ne sont pas un detail : sans eux, le
detecteur d'anomalies n'aurait aucun exemple de ce qu'il doit reperer.
"""

from __future__ import annotations

from dataclasses import dataclass

import numpy as np
import pandas as pd

# Potentiel de production par race, en facteur multiplicatif.
RACES: dict[str, float] = {
    "Holstein": 1.00,
    "Pie Rouge Norvegienne": 0.92,
    "Montbeliarde": 0.88,
    "Croisee": 0.72,
    "Zebu malgache": 0.45,
}

# Facteur par rang de lactation : la production monte jusqu'au 4e rang,
# puis decline.
RANGS: dict[int, float] = {1: 0.78, 2: 0.92, 3: 1.00, 4: 1.00, 5: 0.95, 6: 0.88}

PARAMETRES_WOOD = (12.5, 0.21, 0.0032)


def courbe_wood(jours: np.ndarray, a: float = PARAMETRES_WOOD[0],
                b: float = PARAMETRES_WOOD[1], c: float = PARAMETRES_WOOD[2]) -> np.ndarray:
    """Production quotidienne theorique selon la fonction de Wood."""
    jours = np.maximum(jours, 1)
    return a * (jours ** b) * np.exp(-c * jours)


@dataclass(frozen=True)
class Reglages:
    nombre_vaches: int = 120
    jours: int = 300
    graine: int = 20261213
    probabilite_episode: float = 0.015
    duree_episode: tuple[int, int] = (2, 5)
    intensite_episode: tuple[float, float] = (0.25, 0.6)


def generer(reglages: Reglages | None = None) -> pd.DataFrame:
    """Construit l'historique simule, une ligne par vache et par jour.

    Colonnes produites : ``bovin_id``, ``jour``, ``jours_lactation``,
    ``race``, ``rang_lactation``, ``age_mois``, ``litres`` et
    ``episode_sanitaire``. Cette derniere colonne est la verite terrain des
    anomalies ; elle sert a mesurer le detecteur, jamais a l'entrainer.
    """
    reglages = reglages or Reglages()
    alea = np.random.default_rng(reglages.graine)

    races = list(RACES)
    lignes: list[dict[str, object]] = []

    for bovin_id in range(1, reglages.nombre_vaches + 1):
        race = races[int(alea.integers(0, len(races)))]
        rang = int(alea.integers(1, 7))
        # Chaque vache est a un stade different de sa lactation au premier
        # jour simule : c'est ce qui donne un troupeau realiste.
        debut_lactation = int(alea.integers(1, 260))
        age_mois = 24 + (rang - 1) * 13 + int(alea.integers(0, 10))
        potentiel = RACES[race] * RANGS[rang] * float(alea.normal(1.0, 0.07))

        jours_restants_episode = 0
        intensite = 0.0

        for jour in range(reglages.jours):
            jours_lactation = debut_lactation + jour

            if jours_lactation > 320:
                continue

            if jours_restants_episode > 0:
                jours_restants_episode -= 1
            elif alea.random() < reglages.probabilite_episode:
                jours_restants_episode = int(alea.integers(*reglages.duree_episode))
                intensite = float(alea.uniform(*reglages.intensite_episode))

            theorique = float(courbe_wood(np.array([jours_lactation]))[0]) * potentiel
            bruit = float(alea.normal(1.0, 0.06))
            chute = (1.0 - intensite) if jours_restants_episode > 0 else 1.0

            lignes.append({
                "bovin_id": bovin_id,
                "jour": jour,
                "jours_lactation": jours_lactation,
                "race": race,
                "rang_lactation": rang,
                "age_mois": age_mois + jour // 30,
                "litres": round(max(0.0, theorique * bruit * chute), 2),
                "episode_sanitaire": jours_restants_episode > 0,
            })

    return pd.DataFrame(lignes)


def caracteristiques(cadre: pd.DataFrame) -> pd.DataFrame:
    """Ajoute les variables que le modele utilisera reellement.

    La moyenne des sept derniers jours est la variable la plus utile, et de
    loin : elle resume l'etat courant de l'animal mieux que son age ou sa
    race. Elle est decalee d'un jour (``shift``), sinon le modele lirait la
    reponse dans la question.
    """
    cadre = cadre.sort_values(["bovin_id", "jour"]).copy()
    groupes = cadre.groupby("bovin_id", sort=False)["litres"]

    cadre["moyenne_7j"] = groupes.transform(
        lambda serie: serie.shift(1).rolling(7, min_periods=2).mean()
    )
    cadre["moyenne_3j"] = groupes.transform(
        lambda serie: serie.shift(1).rolling(3, min_periods=1).mean()
    )
    cadre["ecart_type_7j"] = groupes.transform(
        lambda serie: serie.shift(1).rolling(7, min_periods=3).std()
    )

    return cadre.dropna(subset=["moyenne_7j"]).reset_index(drop=True)
