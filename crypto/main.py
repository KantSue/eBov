"""
Microservice de cryptographie d'eBov.

Il expose les primitives de crypto_core en HTTP pour que Laravel les
utilise. Le service est volontairement sans etat et sans base : il ne
conserve aucune cle, il calcule et renvoie. Les cles vivent dans la base
Laravel, enveloppees ; elles ne transitent ici que le temps d'un appel.

Lancement :

    uvicorn main:app --host 127.0.0.1 --port 8001

Le service ne doit jamais etre expose publiquement : il accepte de
dechiffrer et de signer tout ce qu'on lui presente avec la bonne cle. Il
s'ecoute donc sur la boucle locale, et un jeton partage peut etre exige par
la variable EBOV_CRYPTO_JETON.
"""

from __future__ import annotations

import os
import secrets

from fastapi import Depends, FastAPI, Header, HTTPException, status
from pydantic import BaseModel, Field

import crypto_core

app = FastAPI(
    title="eBov — service de cryptographie",
    description="Hachage, AES-256-GCM et RSA pour la plateforme de gestion bovine.",
    version="1.0.0",
)

JETON_ATTENDU = os.environ.get("EBOV_CRYPTO_JETON")


def verifier_jeton(authorization: str | None = Header(default=None)) -> None:
    """Controle du jeton partage, quand il est configure.

    La comparaison passe par compare_digest : comparer deux chaines avec ==
    s'arrete au premier octet different, et ce temps de reponse suffit a
    deviner le jeton octet par octet.
    """
    if JETON_ATTENDU is None:
        return

    presente = (authorization or "").removeprefix("Bearer ").strip()

    if not secrets.compare_digest(presente, JETON_ATTENDU):
        raise HTTPException(status.HTTP_401_UNAUTHORIZED, "Jeton de service invalide.")


# --------------------------------------------------------------------------
# Corps de requete
# --------------------------------------------------------------------------


class DemandeChiffrement(BaseModel):
    clair: str
    cle: str


class DemandeDechiffrement(BaseModel):
    message: str
    cle: str


class DemandeEnveloppe(BaseModel):
    cle: str
    pem_publique: str


class DemandeOuvertureEnveloppe(BaseModel):
    enveloppe: str
    pem_privee: str


class DemandeSignature(BaseModel):
    message: str
    pem_privee: str


class DemandeVerification(BaseModel):
    message: str
    signature: str
    pem_publique: str


class DemandeEmpreinte(BaseModel):
    message: str
    cle: str


class DemandeMerkle(BaseModel):
    empreintes: list[str] = Field(default_factory=list)


class DemandePaireRsa(BaseModel):
    taille: int = 2048


# --------------------------------------------------------------------------
# Routes
# --------------------------------------------------------------------------


@app.get("/sante")
def sante() -> dict[str, str]:
    """Verifie que le service repond, sans rien reveler de plus."""
    return {"statut": "ok", "service": "crypto"}


@app.post("/cle/aes", dependencies=[Depends(verifier_jeton)])
def route_cle_aes() -> dict[str, str]:
    return {"cle": crypto_core.generer_cle_aes()}


@app.post("/cle/rsa", dependencies=[Depends(verifier_jeton)])
def route_cle_rsa(demande: DemandePaireRsa | None = None) -> dict[str, str]:
    taille = demande.taille if demande else 2048
    return crypto_core.generer_paire_rsa(taille)


@app.post("/chiffrer", dependencies=[Depends(verifier_jeton)])
def route_chiffrer(demande: DemandeChiffrement) -> dict[str, str]:
    return {"message": crypto_core.chiffrer(demande.clair, demande.cle)}


@app.post("/dechiffrer", dependencies=[Depends(verifier_jeton)])
def route_dechiffrer(demande: DemandeDechiffrement) -> dict[str, str]:
    try:
        return {"clair": crypto_core.dechiffrer(demande.message, demande.cle)}
    except crypto_core.DonneeAlteree as erreur:
        # 422 : Laravel traduit ce code en « donnee alteree ».
        raise HTTPException(status.HTTP_422_UNPROCESSABLE_ENTITY, str(erreur)) from erreur


@app.post("/enveloppe", dependencies=[Depends(verifier_jeton)])
def route_enveloppe(demande: DemandeEnveloppe) -> dict[str, str]:
    return {"enveloppe": crypto_core.enveloppe_cle(demande.cle, demande.pem_publique)}


@app.post("/enveloppe/ouvrir", dependencies=[Depends(verifier_jeton)])
def route_ouvrir_enveloppe(demande: DemandeOuvertureEnveloppe) -> dict[str, str]:
    try:
        return {"cle": crypto_core.ouvre_enveloppe(demande.enveloppe, demande.pem_privee)}
    except crypto_core.DonneeAlteree as erreur:
        raise HTTPException(status.HTTP_422_UNPROCESSABLE_ENTITY, str(erreur)) from erreur


@app.post("/signer", dependencies=[Depends(verifier_jeton)])
def route_signer(demande: DemandeSignature) -> dict[str, str]:
    return {"signature": crypto_core.signer(demande.message, demande.pem_privee)}


@app.post("/verifier", dependencies=[Depends(verifier_jeton)])
def route_verifier(demande: DemandeVerification) -> dict[str, bool]:
    return {"valide": crypto_core.verifier(demande.message, demande.signature, demande.pem_publique)}


@app.post("/empreinte", dependencies=[Depends(verifier_jeton)])
def route_empreinte(demande: DemandeEmpreinte) -> dict[str, str]:
    return {"empreinte": crypto_core.empreinte(demande.message, demande.cle)}


@app.post("/merkle", dependencies=[Depends(verifier_jeton)])
def route_merkle(demande: DemandeMerkle) -> dict[str, str | int]:
    return {
        "racine": crypto_core.racine_merkle(demande.empreintes),
        "feuilles": len(demande.empreintes),
    }


@app.exception_handler(crypto_core.ErreurCrypto)
def gerer_erreur_crypto(_request, exception: crypto_core.ErreurCrypto):
    """Les echecs cryptographiques ne detaillent pas leur cause : une erreur
    bavarde renseigne un attaquant sur ce qui a echoue."""
    from fastapi.responses import JSONResponse

    return JSONResponse(status_code=400, content={"erreur": str(exception)})
