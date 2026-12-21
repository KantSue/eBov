
from __future__ import annotations

import base64
import hashlib
import hmac
import os

from cryptography.exceptions import InvalidTag, InvalidSignature
from cryptography.hazmat.primitives import hashes, serialization
from cryptography.hazmat.primitives.asymmetric import padding, rsa
from cryptography.hazmat.primitives.ciphers.aead import AESGCM

VERSION_MESSAGE = "v1"
TAILLE_NONCE = 12
TAILLE_TAG = 16
TAILLE_CLE_AES = 32

ALGO_PSS = "rsa-pss-sha256"
ALGO_PKCS1 = "rsa-pkcs1-sha256"


class ErreurCrypto(Exception):
    pass


class DonneeAlteree(ErreurCrypto):
    pass



def _b64url(brut: bytes) -> str:
    return base64.urlsafe_b64encode(brut).decode().rstrip("=")


def _debase64url(encode: str) -> bytes:
    remplissage = "=" * (-len(encode) % 4)
    return base64.urlsafe_b64decode(encode + remplissage)


def _cle_binaire(cle_b64: str) -> bytes:
    brute = base64.b64decode(cle_b64)
    if len(brute) != TAILLE_CLE_AES:
        raise ErreurCrypto("La cle AES doit faire 256 bits.")
    return brute


def generer_cle_aes() -> str:
    return base64.b64encode(os.urandom(TAILLE_CLE_AES)).decode()


def generer_paire_rsa(taille: int = 2048) -> dict[str, str]:
   
    privee = rsa.generate_private_key(public_exponent=65537, key_size=taille)

    pem_privee = privee.private_bytes(
        encoding=serialization.Encoding.PEM,
        format=serialization.PrivateFormat.TraditionalOpenSSL,
        encryption_algorithm=serialization.NoEncryption(),
    ).decode()

    pem_publique = privee.public_key().public_bytes(
        encoding=serialization.Encoding.PEM,
        format=serialization.PublicFormat.SubjectPublicKeyInfo,
    ).decode()

    return {"privee": pem_privee, "publique": pem_publique}


def chiffrer(clair: str, cle_b64: str) -> str:
   
    nonce = os.urandom(TAILLE_NONCE)
    scelle = AESGCM(_cle_binaire(cle_b64)).encrypt(nonce, clair.encode(), None)

    chiffre, tag = scelle[:-TAILLE_TAG], scelle[-TAILLE_TAG:]

    return ".".join([VERSION_MESSAGE, _b64url(nonce), _b64url(chiffre), _b64url(tag)])


def dechiffrer(message: str, cle_b64: str) -> str:
    parties = message.split(".")

    if len(parties) != 4 or parties[0] != VERSION_MESSAGE:
        raise ErreurCrypto("Format de message chiffre invalide.")

    _, nonce, chiffre, tag = parties

    try:
        clair = AESGCM(_cle_binaire(cle_b64)).decrypt(
            _debase64url(nonce),
            _debase64url(chiffre) + _debase64url(tag),
            None,
        )
    except InvalidTag as erreur:
        raise DonneeAlteree("Donnee alteree ou cle incorrecte.") from erreur

    return clair.decode()


def _remplissage_oaep() -> padding.OAEP:
   
    return padding.OAEP(
        mgf=padding.MGF1(algorithm=hashes.SHA1()),
        algorithm=hashes.SHA1(),
        label=None,
    )


def enveloppe_cle(cle_b64: str, pem_publique: str) -> str:
    publique = serialization.load_pem_public_key(pem_publique.encode())
    enveloppe = publique.encrypt(base64.b64decode(cle_b64), _remplissage_oaep())
    return base64.b64encode(enveloppe).decode()


def ouvre_enveloppe(enveloppe_b64: str, pem_privee: str) -> str:
    privee = serialization.load_pem_private_key(pem_privee.encode(), password=None)

    try:
        brute = privee.decrypt(base64.b64decode(enveloppe_b64), _remplissage_oaep())
    except ValueError as erreur:
        raise DonneeAlteree("Enveloppe illisible avec cette cle.") from erreur

    return base64.b64encode(brute).decode()



def signer(message: str, pem_privee: str) -> str:
    
    privee = serialization.load_pem_private_key(pem_privee.encode(), password=None)

    signature = privee.sign(
        message.encode(),
        padding.PSS(mgf=padding.MGF1(hashes.SHA256()), salt_length=padding.PSS.DIGEST_LENGTH),
        hashes.SHA256(),
    )

    return f"{ALGO_PSS}:{base64.b64encode(signature).decode()}"


def verifier(message: str, signature: str, pem_publique: str) -> bool:
    if ":" not in signature:
        raise ErreurCrypto("Signature sans algorithme.")

    algorithme, valeur = signature.split(":", 1)

    if algorithme == ALGO_PSS:
        remplissage = padding.PSS(
            mgf=padding.MGF1(hashes.SHA256()),
            salt_length=padding.PSS.DIGEST_LENGTH,
        )
    elif algorithme == ALGO_PKCS1:
        remplissage = padding.PKCS1v15()
    else:
        raise ErreurCrypto(f"Algorithme de signature inconnu : {algorithme}")

    publique = serialization.load_pem_public_key(pem_publique.encode())

    try:
        publique.verify(base64.b64decode(valeur), message.encode(), remplissage, hashes.SHA256())
    except InvalidSignature:
        return False

    return True


def empreinte(message: str, cle_b64: str) -> str:
    return hmac.new(
        _cle_binaire(cle_b64),
        message.encode(),
        hashlib.sha256
    ).hexdigest()

def racine_merkle(empreintes: list[str]) -> str:
    
    if not empreintes:
        return hashlib.sha256(b"").hexdigest()

    niveau = list(empreintes)

    while len(niveau) > 1:
        suivant = []
        for i in range(0, len(niveau), 2):
            gauche = niveau[i]
            droite = niveau[i + 1] if i + 1 < len(niveau) else gauche
            suivant.append(hashlib.sha256(bytes.fromhex(gauche) + bytes.fromhex(droite)).hexdigest())
        niveau = suivant

    return niveau[0]
