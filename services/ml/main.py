"""Service de prevision eBov.

Quatre routes utiles, une route de sante, et le contrat fixe par le client
PHP ``App\\Services\\ML\\ClientPrevision`` : chaque reponse porte
``version_modele`` et ``predictions``. Laravel range ces previsions dans sa
table et ne sait rien du modele qui les a produites, hormis sa version.

Le service repond meme sans modele entraine. ``/sante`` l'annonce alors, et
les routes de prevision renvoient une liste vide plutot qu'une erreur :
l'application doit rester utilisable sans previsions, elles aident a
decider, elles ne commandent rien.
"""

from __future__ import annotations

import os
import secrets

from fastapi import Depends, FastAPI, Header, HTTPException
from pydantic import BaseModel, Field

import anomalies
import modele
import rentabilite
import stocks

VERSION_SERVICE = "1.0.0"

application = FastAPI(
    title="eBov - service de prevision",
    version=VERSION_SERVICE,
    description=(
        "Prevision de production laitiere, detection d'anomalies, "
        "ruptures de stock et rentabilite du troupeau."
    ),
)

# Charge une fois au demarrage : recharger le modele a chaque requete
# couterait plus cher que la prediction elle-meme.
_modele, _version_modele = modele.charger()


def verifier_jeton(authorization: str | None = Header(default=None)) -> None:
    """Jeton partage, si la variable d'environnement en definit un.

    Le service n'est pas destine a etre expose : il ecoute en local, et
    Laravel est son seul client. Le jeton est une seconde barriere pour le
    cas ou il le serait quand meme.
    """
    attendu = os.environ.get("EBOV_ML_JETON")

    if not attendu:
        return

    recu = (authorization or "").removeprefix("Bearer ").strip()

    if not secrets.compare_digest(recu, attendu):
        raise HTTPException(status_code=401, detail="Jeton invalide.")


class Traite(BaseModel):
    date: str
    moment: str | None = None
    litres: float


class Animal(BaseModel):
    bovin_id: int
    race: str | None = None
    age_mois: int | None = None
    rang_lactation: int | None = None
    jours_lactation: int | None = None
    historique: list[Traite] = Field(default_factory=list)


class DemandeProduction(BaseModel):
    animaux: list[Animal]
    horizon_jours: int = Field(default=7, ge=1, le=30)


class Observation(BaseModel):
    bovin_id: int
    date: str
    litres: float
    litres_attendus: float


class DemandeAnomalies(BaseModel):
    observations: list[Observation]
    seuil: float = Field(default=anomalies.SEUIL_DEFAUT, gt=0, lt=1)


class Consommation(BaseModel):
    date: str
    quantite: float


class IntrantSuivi(BaseModel):
    intrant_id: int
    nom: str | None = None
    quantite_disponible: float
    consommations: list[Consommation] = Field(default_factory=list)


class DemandeRupture(BaseModel):
    intrants: list[IntrantSuivi]
    horizon_jours: int = Field(default=30, ge=1, le=365)


class VacheSuivie(BaseModel):
    bovin_id: int
    numero_boucle: str | None = None
    race: str | None = None
    rang_lactation: int | None = None
    jours_lactation: int | None = None
    jours_en_production: int | None = None
    litres_collectables: float = 0.0
    litres_ecartes: float = 0.0
    cout_soins: float = 0.0
    cout_alimentation: float = 0.0
    amortissement: float = 0.0


class DemandeRentabilite(BaseModel):
    vaches: list[VacheSuivie]
    prix_litre: float = Field(gt=0)
    jours_periode: int = Field(default=90, ge=7, le=400)


@application.get("/sante")
def sante() -> dict:
    return {
        "statut": "ok",
        "service": "prevision",
        "version_service": VERSION_SERVICE,
        "version_modele": _version_modele,
        "modele_charge": _modele is not None,
    }


@application.post("/prevoir/production", dependencies=[Depends(verifier_jeton)])
def prevoir_production(demande: DemandeProduction) -> dict:
    """Litres attendus par animal, pour chaque jour de l'horizon.

    La prevision avance jour par jour en reinjectant sa propre sortie dans
    la moyenne recente : c'est la seule facon de depasser le lendemain,
    puisque les traites des jours suivants n'existent pas encore. L'erreur
    s'accumule donc avec l'horizon, et c'est pourquoi il est plafonne a
    trente jours.
    """
    if _modele is None:
        return {"version_modele": None, "predictions": []}

    from datetime import date, timedelta

    aujourdhui = date.today()
    predictions: list[dict] = []
    colonnes = modele.VARIABLES_CATEGORIELLES + modele.VARIABLES_NUMERIQUES

    for animal in demande.animaux:
        donnees_animal = animal.model_dump()
        jours_lactation = animal.jours_lactation or 1
        entree = modele.preparer_entree(donnees_animal, jours_lactation)

        for decalage in range(1, demande.horizon_jours + 1):
            entree.loc[0, "jours_lactation"] = jours_lactation + decalage

            litres = float(_modele.predict(entree[colonnes])[0])
            litres = max(0.0, round(litres, 2))

            predictions.append({
                "bovin_id": animal.bovin_id,
                "date_prevue": (aujourdhui + timedelta(days=decalage)).isoformat(),
                "litres_prevus": litres,
                "horizon_jours": decalage,
                # La confiance baisse avec l'horizon : le dire evite qu'une
                # prevision a trente jours soit lue comme une certitude.
                "score": round(max(0.1, 1 - decalage / (demande.horizon_jours + 1)), 4),
            })

            # La prevision du jour devient l'historique du jour suivant.
            moyenne = entree.loc[0, "moyenne_3j"]
            entree.loc[0, "moyenne_3j"] = (2 * float(moyenne) + litres) / 3
            entree.loc[0, "moyenne_7j"] = (6 * float(entree.loc[0, "moyenne_7j"]) + litres) / 7

    return {"version_modele": _version_modele, "predictions": predictions}


@application.post("/detecter/anomalies", dependencies=[Depends(verifier_jeton)])
def detecter_anomalies(demande: DemandeAnomalies) -> dict:
    return {
        "version_modele": _version_modele,
        "predictions": anomalies.detecter(
            [o.model_dump() for o in demande.observations],
            demande.seuil,
        ),
    }


@application.post("/prevoir/rupture", dependencies=[Depends(verifier_jeton)])
def prevoir_rupture(demande: DemandeRupture) -> dict:
    return {
        "version_modele": _version_modele,
        "predictions": stocks.prevoir(
            [i.model_dump() for i in demande.intrants],
            demande.horizon_jours,
        ),
    }


@application.post("/analyser/rentabilite", dependencies=[Depends(verifier_jeton)])
def analyser_rentabilite(demande: DemandeRentabilite) -> dict:
    """Classe le troupeau et designe les vaches qui coutent plus qu'elles ne
    rapportent.

    La version renvoyee n'est pas celle du modele de production : cette
    analyse ne s'appuie pas sur lui. Elle combine un calcul de marge et un
    k-moyennes ajuste sur le troupeau soumis, sans entrainement prealable,
    et il serait trompeur de lui attribuer la version d'un modele qu'elle
    n'utilise pas.
    """
    resultat = rentabilite.analyser(
        [v.model_dump() for v in demande.vaches],
        demande.prix_litre,
        demande.jours_periode,
    )

    return {
        "version_modele": f"rentabilite-{VERSION_SERVICE}-{resultat['methode']}",
        "methode": resultat["methode"],
        "groupes": resultat["groupes"],
        "predictions": resultat["predictions"],
    }
