import { StatutBovin } from '../enums/StatutBovin';

export interface ILigneAlimentResponse {
    "intrant_id": number | null;
    "nom": string;
    "unite": string | null;
    "quantite": number | null;
    "cout": number;
}

export interface ICoutAlimentaireAnimalResponse {
    "bovin"?: {
        "id": number;
        "numero_boucle": string | null;
        "nom": string | null;
        "statut": StatutBovin | null;
    };
    "cout": number;
    "litres_collectables": number;
    "cout_par_litre": number | null;
    "aliments": ILigneAlimentResponse[];
}

export interface ICoutAlimentaireResponse {
    "animaux": ICoutAlimentaireAnimalResponse[];
    "total": {
        "cout": number;
        "litres_collectables": number;
        "cout_par_litre": number | null;
    };
}
