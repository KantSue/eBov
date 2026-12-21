export interface IResultatCampagneResponse {
    "litres_produits": number;
    "litres_collectables": number;
    "litres_ecartes": number;
    "recettes": number;
    "depenses": number;
    "marge": number;

    "cout_revient_litre": number | null;
    "marge_par_litre": number | null;
    "taux_lait_ecarte": number;
}
