"""Modele de prevision de la production laitiere.

Un gradient boosting sur quelques variables simples, et non un reseau de
neurones : avec des milliers de lignes et sept variables, un modele a base
d'arbres apprend mieux, s'entraine en quelques secondes et reste
explicable. Pouvoir dire pourquoi une prevision vaut 14 litres compte
autant que la prevision elle-meme quand un eleveur doit en tirer une
decision.

Le modele est entraine hors ligne par ``entrainer.py``, puis charge par le
service. L'application Laravel ne connait que la version du modele, qu'elle
range avec chaque prevision : une prevision n'est interpretable qu'en
sachant quel modele l'a produite.
"""

from __future__ import annotations

import json
from dataclasses import dataclass
from pathlib import Path

import joblib
import numpy as np
import pandas as pd
from sklearn.compose import ColumnTransformer
from sklearn.ensemble import HistGradientBoostingRegressor
from sklearn.metrics import mean_absolute_error, r2_score
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import OneHotEncoder

VARIABLES_NUMERIQUES = [
    "jours_lactation",
    "rang_lactation",
    "age_mois",
    "moyenne_7j",
    "moyenne_3j",
    "ecart_type_7j",
]
VARIABLES_CATEGORIELLES = ["race"]
CIBLE = "litres"

DOSSIER_MODELE = Path(__file__).parent / "modeles"
CHEMIN_MODELE = DOSSIER_MODELE / "production.joblib"
CHEMIN_METADONNEES = DOSSIER_MODELE / "production.json"


@dataclass(frozen=True)
class Qualite:
    """Ce que vaut le modele, mesure sur des donnees qu'il n'a pas vues."""

    mae: float
    r2: float
    lignes_entrainement: int
    lignes_test: int

    def en_dictionnaire(self) -> dict[str, float | int]:
        return {
            "mae_litres": round(self.mae, 3),
            "r2": round(self.r2, 4),
            "lignes_entrainement": self.lignes_entrainement,
            "lignes_test": self.lignes_test,
        }


def construire() -> Pipeline:
    return Pipeline([
        ("preparation", ColumnTransformer([
            ("race", OneHotEncoder(handle_unknown="ignore"), VARIABLES_CATEGORIELLES),
        ], remainder="passthrough")),
        ("modele", HistGradientBoostingRegressor(
            max_iter=300,
            learning_rate=0.08,
            max_depth=6,
            min_samples_leaf=20,
            random_state=20261213,
        )),
    ])


def separer(cadre: pd.DataFrame, part_test: float = 0.2) -> tuple[pd.DataFrame, pd.DataFrame]:
    """Separe apprentissage et test par animal, pas par ligne.

    Tirer les lignes au hasard laisserait les traites d'une meme vache des
    deux cotes : le modele reconnaitrait l'animal plutot que d'apprendre une
    courbe, et le score annonce serait flatteur mais faux.
    """
    animaux = np.sort(cadre["bovin_id"].unique())
    alea = np.random.default_rng(20261213)
    alea.shuffle(animaux)

    coupe = max(1, int(len(animaux) * (1 - part_test)))
    apprentissage = set(animaux[:coupe].tolist())

    masque = cadre["bovin_id"].isin(apprentissage)

    return cadre[masque].copy(), cadre[~masque].copy()


def entrainer(cadre: pd.DataFrame) -> tuple[Pipeline, Qualite]:
    apprentissage, test = separer(cadre)

    colonnes = VARIABLES_CATEGORIELLES + VARIABLES_NUMERIQUES
    pipeline = construire()
    pipeline.fit(apprentissage[colonnes], apprentissage[CIBLE])

    prevu = pipeline.predict(test[colonnes])

    qualite = Qualite(
        mae=float(mean_absolute_error(test[CIBLE], prevu)),
        r2=float(r2_score(test[CIBLE], prevu)),
        lignes_entrainement=int(len(apprentissage)),
        lignes_test=int(len(test)),
    )

    return pipeline, qualite


def enregistrer(pipeline: Pipeline, qualite: Qualite, version: str) -> None:
    DOSSIER_MODELE.mkdir(parents=True, exist_ok=True)
    joblib.dump(pipeline, CHEMIN_MODELE)
    CHEMIN_METADONNEES.write_text(
        json.dumps({"version_modele": version, "qualite": qualite.en_dictionnaire()}, indent=2),
        encoding="utf-8",
    )


def charger() -> tuple[Pipeline | None, str | None]:
    """Charge le modele entraine, ou (None, None) s'il n'y en a pas.

    Pas d'exception : le service doit pouvoir demarrer avant le premier
    entrainement et le dire par /sante, plutot que de refuser de se lancer.
    """
    if not CHEMIN_MODELE.exists() or not CHEMIN_METADONNEES.exists():
        return None, None

    metadonnees = json.loads(CHEMIN_METADONNEES.read_text(encoding="utf-8"))

    return joblib.load(CHEMIN_MODELE), metadonnees.get("version_modele")


def preparer_entree(animal: dict, jours_lactation: int) -> pd.DataFrame:
    """Met un animal envoye par Laravel sous la forme attendue du modele.

    L'historique arrive en traites (matin et soir) : il est d'abord totalise
    par jour, sinon les moyennes vaudraient la moitie de la production
    quotidienne reelle.
    """
    historique = animal.get("historique") or []

    par_jour: dict[str, float] = {}
    for traite in historique:
        date = str(traite.get("date"))
        par_jour[date] = par_jour.get(date, 0.0) + float(traite.get("litres") or 0.0)

    serie = [par_jour[date] for date in sorted(par_jour)]
    recents = serie[-7:] if serie else [0.0]
    trois = serie[-3:] if serie else [0.0]

    return pd.DataFrame([{
        "race": animal.get("race") or "Croisee",
        "jours_lactation": jours_lactation,
        "rang_lactation": int(animal.get("rang_lactation") or 1),
        "age_mois": int(animal.get("age_mois") or 36),
        "moyenne_7j": float(np.mean(recents)),
        "moyenne_3j": float(np.mean(trois)),
        "ecart_type_7j": float(np.std(recents)) if len(recents) > 2 else 0.0,
    }])
