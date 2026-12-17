"""
Primitives cryptographiques du projet eBov.

Ce module est l'implementation de reference : Laravel ne calcule rien
lui-meme, il envoie ses messages ici et stocke ce qui revient.

Trois outils, trois questions :
  - le hachage (HMAC-SHA256, arbre de Merkle) repond a
    « les donnees ont-elles ete modifiees ? » ;
  - AES-256-GCM repond a « qui peut lire les donnees ? » ;
  - RSA (OAEP pour enfermer, PSS pour signer) repond a
    « qui a emis ce document ? ».

Format des messages chiffres, partage avec le pilote PHP de secours :

    v1.<nonce>.<chiffre>.<tag>

ou chaque partie est encodee en base64url sans remplissage. Le tag GCM est
separe du chiffre pour rester lisible, alors que la bibliotheque Python les
concatene : la conversion est faite ici, pas chez l'appelant.
"""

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
    """Echec d'une operation cryptographique."""


class DonneeAlteree(ErreurCrypto):
    """Le tag d'authentification ne correspond pas : la donnee a ete touchee."""


# --------------------------------------------------------------------------
# Encodage
# --------------------------------------------------------------------------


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


# --------------------------------------------------------------------------
# Generation de cles
# --------------------------------------------------------------------------


def generer_cle_aes() -> str:
    """Cle AES-256 tiree de l'entropie du systeme, renvoyee en base64."""
    return base64.b64encode(os.urandom(TAILLE_CLE_AES)).decode()


def generer_paire_rsa(taille: int = 2048) -> dict[str, str]:
    """Paire RSA au format PEM.

    L'exposant 65537 est le choix habituel : assez grand pour eviter les
    attaques sur petit exposant, assez creux en binaire pour rester rapide.
    """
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


# --------------------------------------------------------------------------
# AES-256-GCM : confidentialite
# --------------------------------------------------------------------------


def chiffrer(clair: str, cle_b64: str) -> str:
    """Chiffre un texte avec un nonce neuf a chaque appel.

    Reutiliser un nonce avec GCM est la faute qui casse tout le schema :
    deux messages chiffres sous le meme couple (cle, nonce) laissent
    retrouver leur difference. Le nonce est donc tire au hasard ici, jamais
    fourni par l'appelant.
    """
    nonce = os.urandom(TAILLE_NONCE)
    scelle = AESGCM(_cle_binaire(cle_b64)).encrypt(nonce, clair.encode(), None)

    chiffre, tag = scelle[:-TAILLE_TAG], scelle[-TAILLE_TAG:]

    return ".".join([VERSION_MESSAGE, _b64url(nonce), _b64url(chiffre), _b64url(tag)])


def dechiffrer(message: str, cle_b64: str) -> str:
    """Dechiffre un message et verifie au passage qu'il n'a pas ete modifie."""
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
        # GCM authentifie : un seul octet modifie en base echoue ici.
        raise DonneeAlteree("Donnee alteree ou cle incorrecte.") from erreur

    return clair.decode()


# --------------------------------------------------------------------------
# RSA-OAEP : proteger la cle AES d'une exploitation
# --------------------------------------------------------------------------


def _remplissage_oaep() -> padding.OAEP:
    """OAEP avec SHA-1.

    Ce n'est pas un oubli : l'extension openssl de PHP utilise SHA-1 par
    defaut pour OAEP, et le pilote PHP de secours doit pouvoir ouvrir une
    enveloppe fabriquee ici. La solidite d'OAEP ne repose pas sur la
    resistance aux collisions du hachage, seulement sur sa propriete de
    fonction aleatoire : SHA-1 y reste acceptable.
    """
    return padding.OAEP(
        mgf=padding.MGF1(algorithm=hashes.SHA1()),
        algorithm=hashes.SHA1(),
        label=None,
    )


def enveloppe_cle(cle_b64: str, pem_publique: str) -> str:
    """Enferme une cle AES dans la cle publique maitre."""
    publique = serialization.load_pem_public_key(pem_publique.encode())
    enveloppe = publique.encrypt(base64.b64decode(cle_b64), _remplissage_oaep())
    return base64.b64encode(enveloppe).decode()


def ouvre_enveloppe(enveloppe_b64: str, pem_privee: str) -> str:
    """Ouvre une enveloppe avec la cle privee maitre."""
    privee = serialization.load_pem_private_key(pem_privee.encode(), password=None)

    try:
        brute = privee.decrypt(base64.b64decode(enveloppe_b64), _remplissage_oaep())
    except ValueError as erreur:
        raise DonneeAlteree("Enveloppe illisible avec cette cle.") from erreur

    return base64.b64encode(brute).decode()


# --------------------------------------------------------------------------
# RSA-PSS : authenticite des documents
# --------------------------------------------------------------------------


def signer(message: str, pem_privee: str) -> str:
    """Signe un document en RSA-PSS SHA-256.

    PSS est prefere a PKCS#1 v1.5 parce qu'il ajoute un sel aleatoire : deux
    signatures du meme document different, et le schema beneficie d'une
    preuve de securite que v1.5 n'a pas.

    L'algorithme est inscrit en tete de la signature. Un bon de livraison
    signe il y a six mois reste donc verifiable meme si le projet change de
    schema entre-temps.
    """
    privee = serialization.load_pem_private_key(pem_privee.encode(), password=None)

    signature = privee.sign(
        message.encode(),
        padding.PSS(mgf=padding.MGF1(hashes.SHA256()), salt_length=padding.PSS.DIGEST_LENGTH),
        hashes.SHA256(),
    )

    return f"{ALGO_PSS}:{base64.b64encode(signature).decode()}"


def verifier(message: str, signature: str, pem_publique: str) -> bool:
    """Verifie une signature, quel que soit le pilote qui l'a produite."""
    if ":" not in signature:
        raise ErreurCrypto("Signature sans algorithme.")

    algorithme, valeur = signature.split(":", 1)

    if algorithme == ALGO_PSS:
        remplissage = padding.PSS(
            mgf=padding.MGF1(hashes.SHA256()),
            salt_length=padding.PSS.DIGEST_LENGTH,
        )
    elif algorithme == ALGO_PKCS1:
        # Produite par le pilote PHP de secours, que l'on doit savoir lire.
        remplissage = padding.PKCS1v15()
    else:
        raise ErreurCrypto(f"Algorithme de signature inconnu : {algorithme}")

    publique = serialization.load_pem_public_key(pem_publique.encode())

    try:
        publique.verify(base64.b64decode(valeur), message.encode(), remplissage, hashes.SHA256())
    except InvalidSignature:
        return False

    return True


# --------------------------------------------------------------------------
# Hachage : integrite
# --------------------------------------------------------------------------


def empreinte(message: str, cle_b64: str) -> str:
    """HMAC-SHA256 en hexadecimal.

    Un HMAC plutot qu'un simple SHA-256 : sans la cle de l'exploitation, un
    attaquant qui a vole la base ne peut pas recalculer une chaine coherente
    apres avoir modifie une ligne.
    """
    return hmac.new(_cle_binaire(cle_b64), message.encode(), hashlib.sha256).hexdigest()


def racine_merkle(empreintes: list[str]) -> str:
    """Racine de l'arbre de Merkle construit sur des empreintes hexadecimales.

    Les feuilles sont prises dans l'ordre recu ; si un niveau compte un
    nombre impair de noeuds, le dernier est double pour completer la paire.

    L'interet par rapport a un simple hachage de la concatenation : on peut
    prouver qu'une traite precise appartient a la journee scellee en ne
    revelant que les quelques empreintes du chemin, et non toute la journee.
    """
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
