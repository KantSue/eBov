"""Le contrat de l'API, tel que le client PHP l'attend.

ClientPrevision lit exactement deux cles dans chaque reponse :
``version_modele`` et ``predictions``. Si l'une disparait, Laravel
enregistre des previsions vides sans le moindre message d'erreur : la panne
serait silencieuse. Ces tests sont la pour qu'elle ne le soit pas.
"""

from __future__ import annotations

import sys
from pathlib import Path

from fastapi.testclient import TestClient

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

import main  # noqa: E402

client = TestClient(main.application)

ANIMAL = {
    "bovin_id": 7,
    "race": "Holstein",
    "age_mois": 48,
    "rang_lactation": 3,
    "jours_lactation": 80,
    "historique": [
        {"date": "2026-12-09", "moment": "matin", "litres": 8.2},
        {"date": "2026-12-09", "moment": "soir", "litres": 6.4},
        {"date": "2026-12-10", "moment": "matin", "litres": 8.0},
        {"date": "2026-12-10", "moment": "soir", "litres": 6.3},
        {"date": "2026-12-11", "moment": "matin", "litres": 8.4},
        {"date": "2026-12-11", "moment": "soir", "litres": 6.1},
    ],
}


def test_la_route_de_sante_dit_si_un_modele_est_charge():
    reponse = client.get("/sante")

    assert reponse.status_code == 200

    corps = reponse.json()
    assert corps["statut"] == "ok"
    assert "version_modele" in corps
    assert "modele_charge" in corps


def test_la_prevision_de_production_respecte_le_contrat():
    reponse = client.post("/prevoir/production", json={"animaux": [ANIMAL], "horizon_jours": 7})

    assert reponse.status_code == 200

    corps = reponse.json()
    assert set(corps) >= {"version_modele", "predictions"}

    if not corps["predictions"]:
        return  # Service demarre sans modele entraine : rien a verifier de plus.

    assert len(corps["predictions"]) == 7, "Une prevision par jour de l'horizon."

    premiere = corps["predictions"][0]
    assert set(premiere) >= {"bovin_id", "date_prevue", "litres_prevus", "score"}
    assert premiere["bovin_id"] == 7
    assert 0 <= premiere["litres_prevus"] < 50


def test_la_confiance_baisse_avec_l_horizon():
    """Une prevision a trente jours ne vaut pas celle du lendemain."""
    reponse = client.post("/prevoir/production", json={"animaux": [ANIMAL], "horizon_jours": 10})
    predictions = reponse.json()["predictions"]

    if not predictions:
        return

    assert predictions[0]["score"] > predictions[-1]["score"]


def test_un_horizon_hors_bornes_est_refuse():
    reponse = client.post("/prevoir/production", json={"animaux": [ANIMAL], "horizon_jours": 400})

    assert reponse.status_code == 422, "Au-dela de trente jours, la prevision ne veut plus rien dire."


def test_un_animal_mal_forme_est_refuse():
    reponse = client.post("/prevoir/production", json={"animaux": [{"race": "Holstein"}]})

    assert reponse.status_code == 422, "bovin_id est obligatoire."


def test_la_detection_d_anomalies_respecte_le_contrat():
    reponse = client.post("/detecter/anomalies", json={
        "observations": [
            {"bovin_id": 1, "date": "2026-12-12", "litres": 9.0, "litres_attendus": 15.0},
            {"bovin_id": 2, "date": "2026-12-12", "litres": 14.6, "litres_attendus": 15.0},
        ],
    })

    assert reponse.status_code == 200

    predictions = reponse.json()["predictions"]
    assert len(predictions) == 2
    assert predictions[0]["anomalie"] is True
    assert predictions[1]["anomalie"] is False


def test_la_prevision_de_rupture_respecte_le_contrat():
    reponse = client.post("/prevoir/rupture", json={
        "intrants": [{
            "intrant_id": 3,
            "nom": "Provende laitiere",
            "quantite_disponible": 100.0,
            "consommations": [
                {"date": f"2026-12-{jour:02d}", "quantite": 10.0} for jour in range(4, 14)
            ],
        }],
        "horizon_jours": 30,
    })

    assert reponse.status_code == 200

    [prediction] = reponse.json()["predictions"]
    assert set(prediction) >= {"intrant_id", "jours_restants", "date_rupture", "score"}
    assert prediction["intrant_id"] == 3


def test_une_liste_vide_ne_fait_pas_tomber_le_service():
    for chemin, corps in [
        ("/prevoir/production", {"animaux": []}),
        ("/detecter/anomalies", {"observations": []}),
        ("/prevoir/rupture", {"intrants": []}),
        ("/analyser/rentabilite", {"vaches": [], "prix_litre": 1550.0}),
    ]:
        reponse = client.post(chemin, json=corps)

        assert reponse.status_code == 200, chemin
        assert reponse.json()["predictions"] == []


def test_le_jeton_partage_protege_les_routes_quand_il_est_defini(monkeypatch):
    monkeypatch.setenv("EBOV_ML_JETON", "jeton-de-test")

    refuse = client.post("/detecter/anomalies", json={"observations": []})
    assert refuse.status_code == 401

    accepte = client.post(
        "/detecter/anomalies",
        json={"observations": []},
        headers={"Authorization": "Bearer jeton-de-test"},
    )
    assert accepte.status_code == 200


def test_sans_jeton_configure_les_routes_restent_ouvertes():
    """Le service ecoute en local, Laravel est son seul client."""
    reponse = client.post("/detecter/anomalies", json={"observations": []})

    assert reponse.status_code == 200


def troupeau(nombre: int = 12) -> list[dict]:
    return [{
        "bovin_id": i,
        "numero_boucle": f"MG-{i:03d}",
        "race": "Holstein",
        "rang_lactation": 3,
        "jours_lactation": 120,
        "jours_en_production": 90,
        "litres_collectables": (18.0 if i < 9 else 6.0) * 90,
        "litres_ecartes": 0.0,
        "cout_soins": 0.0 if i < 9 else 250_000.0,
        "cout_alimentation": 180_000.0,
        "amortissement": 30_000.0,
    } for i in range(1, nombre + 1)]


def test_l_analyse_de_rentabilite_respecte_le_contrat():
    reponse = client.post("/analyser/rentabilite", json={
        "vaches": troupeau(),
        "prix_litre": 1550.0,
        "jours_periode": 90,
    })

    assert reponse.status_code == 200

    corps = reponse.json()
    assert set(corps) >= {"version_modele", "predictions", "methode", "groupes"}
    assert len(corps["predictions"]) == 12

    premiere = corps["predictions"][0]
    assert set(premiere) >= {"bovin_id", "marge", "segment", "rang", "score", "motif"}
    assert premiere["rang"] == 1, "La liste est triee de la moins rentable a la meilleure."


def test_la_version_annoncee_n_est_pas_celle_du_modele_de_production():
    """Cette analyse n'utilise pas le modele de production.

    Lui attribuer sa version laisserait croire qu'une reconstruction du
    modele a change le classement du troupeau, ce qui est faux.
    """
    reponse = client.post("/analyser/rentabilite", json={
        "vaches": troupeau(),
        "prix_litre": 1550.0,
    })

    assert reponse.json()["version_modele"].startswith("rentabilite-")


def test_un_prix_du_litre_absent_ou_nul_est_refuse():
    """Sans prix, la marge n'existe pas : mieux vaut refuser que renvoyer
    des zeros qui passeraient pour des resultats."""
    sans_prix = client.post("/analyser/rentabilite", json={"vaches": troupeau(8)})
    assert sans_prix.status_code == 422

    prix_nul = client.post("/analyser/rentabilite", json={
        "vaches": troupeau(8),
        "prix_litre": 0,
    })
    assert prix_nul.status_code == 422


def test_un_troupeau_vide_renvoie_une_liste_vide():
    reponse = client.post("/analyser/rentabilite", json={
        "vaches": [],
        "prix_litre": 1550.0,
    })

    assert reponse.status_code == 200
    assert reponse.json()["predictions"] == []
