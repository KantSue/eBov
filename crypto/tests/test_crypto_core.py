"""
Tests des primitives cryptographiques.

On y verifie surtout ce qui doit echouer : un chiffrement qui se dechiffre
ne prouve pas grand-chose, alors qu'un octet modifie qui passe inapercu
signalerait un schema inutile.
"""

from __future__ import annotations

import base64

import pytest

import crypto_core


# --------------------------------------------------------------------------
# AES-256-GCM
# --------------------------------------------------------------------------


def test_un_texte_chiffre_puis_dechiffre_est_inchange():
    cle = crypto_core.generer_cle_aes()

    message = crypto_core.chiffrer("Vache 042 : mammite, penicilline", cle)

    assert crypto_core.dechiffrer(message, cle) == "Vache 042 : mammite, penicilline"


def test_le_chiffre_ne_laisse_pas_voir_le_clair():
    cle = crypto_core.generer_cle_aes()

    message = crypto_core.chiffrer("penicilline", cle)

    assert "penicilline" not in message
    assert message.startswith("v1.")


def test_deux_chiffrements_du_meme_texte_different():
    """Le nonce change a chaque appel : sans cela, on verrait quelles lignes
    de la base portent la meme valeur."""
    cle = crypto_core.generer_cle_aes()

    assert crypto_core.chiffrer("meme texte", cle) != crypto_core.chiffrer("meme texte", cle)


def test_un_octet_modifie_est_detecte():
    cle = crypto_core.generer_cle_aes()
    message = crypto_core.chiffrer("12 litres", cle)

    version, nonce, chiffre, tag = message.split(".")
    altere = ".".join([version, nonce, chiffre[:-1] + ("A" if chiffre[-1] != "A" else "B"), tag])

    with pytest.raises(crypto_core.DonneeAlteree):
        crypto_core.dechiffrer(altere, cle)


def test_une_autre_cle_ne_dechiffre_pas():
    message = crypto_core.chiffrer("secret", crypto_core.generer_cle_aes())

    with pytest.raises(crypto_core.DonneeAlteree):
        crypto_core.dechiffrer(message, crypto_core.generer_cle_aes())


def test_une_cle_de_mauvaise_taille_est_refusee():
    with pytest.raises(crypto_core.ErreurCrypto):
        crypto_core.chiffrer("secret", base64.b64encode(b"trop court").decode())


# --------------------------------------------------------------------------
# RSA-OAEP
# --------------------------------------------------------------------------


def test_une_cle_aes_survit_a_l_enveloppe():
    paire = crypto_core.generer_paire_rsa()
    cle = crypto_core.generer_cle_aes()

    enveloppe = crypto_core.enveloppe_cle(cle, paire["publique"])

    assert crypto_core.ouvre_enveloppe(enveloppe, paire["privee"]) == cle


def test_une_autre_cle_privee_n_ouvre_pas_l_enveloppe():
    enveloppe = crypto_core.enveloppe_cle(
        crypto_core.generer_cle_aes(),
        crypto_core.generer_paire_rsa()["publique"],
    )

    with pytest.raises(crypto_core.DonneeAlteree):
        crypto_core.ouvre_enveloppe(enveloppe, crypto_core.generer_paire_rsa()["privee"])


# --------------------------------------------------------------------------
# RSA-PSS
# --------------------------------------------------------------------------


def test_une_signature_valide_est_reconnue():
    paire = crypto_core.generer_paire_rsa()
    bon = '{"litres":"120.00","client_id":3}'

    signature = crypto_core.signer(bon, paire["privee"])

    assert signature.startswith("rsa-pss-sha256:")
    assert crypto_core.verifier(bon, signature, paire["publique"]) is True


def test_un_bon_de_livraison_retouche_invalide_la_signature():
    paire = crypto_core.generer_paire_rsa()
    signature = crypto_core.signer('{"litres":"120.00"}', paire["privee"])

    assert crypto_core.verifier('{"litres":"200.00"}', signature, paire["publique"]) is False


def test_une_signature_d_une_autre_exploitation_est_rejetee():
    bon = '{"litres":"120.00"}'
    signature = crypto_core.signer(bon, crypto_core.generer_paire_rsa()["privee"])

    assert crypto_core.verifier(bon, signature, crypto_core.generer_paire_rsa()["publique"]) is False


def test_un_algorithme_inconnu_est_refuse():
    paire = crypto_core.generer_paire_rsa()

    with pytest.raises(crypto_core.ErreurCrypto):
        crypto_core.verifier("message", "algo-maison:AAAA", paire["publique"])


# --------------------------------------------------------------------------
# HMAC et Merkle
# --------------------------------------------------------------------------


def test_l_empreinte_est_stable_et_depend_de_la_cle():
    cle_a = crypto_core.generer_cle_aes()
    cle_b = crypto_core.generer_cle_aes()

    assert crypto_core.empreinte("traite 12 L", cle_a) == crypto_core.empreinte("traite 12 L", cle_a)
    assert crypto_core.empreinte("traite 12 L", cle_a) != crypto_core.empreinte("traite 12 L", cle_b)


def test_la_racine_change_si_une_feuille_change():
    cle = crypto_core.generer_cle_aes()
    feuilles = [crypto_core.empreinte(f"traite {i}", cle) for i in range(5)]

    racine = crypto_core.racine_merkle(feuilles)

    feuilles[2] = crypto_core.empreinte("traite falsifiee", cle)

    assert crypto_core.racine_merkle(feuilles) != racine


def test_la_racine_change_si_une_feuille_disparait():
    cle = crypto_core.generer_cle_aes()
    feuilles = [crypto_core.empreinte(f"traite {i}", cle) for i in range(6)]

    racine = crypto_core.racine_merkle(feuilles)

    assert crypto_core.racine_merkle(feuilles[:-1]) != racine


def test_la_racine_est_stable_pour_les_memes_feuilles():
    feuilles = ["aa" * 32, "bb" * 32, "cc" * 32]

    assert crypto_core.racine_merkle(feuilles) == crypto_core.racine_merkle(feuilles)


def test_une_journee_sans_traite_a_une_racine_definie():
    assert len(crypto_core.racine_merkle([])) == 64
