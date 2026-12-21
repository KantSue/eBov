import { SexeBovin } from '../enums/SexeBovin';
import { StatutBovin } from '../enums/StatutBovin';

export interface IBovinRequest {
    "unite_production_id": number | null;
    "mere_id"?: number | null;
    "numero_boucle": string;
    "nom"?: string | null;
    "race": string;
    "sexe": SexeBovin;

    "date_naissance": string;
    "statut": StatutBovin;

    "rang_lactation"?: number | null;
    "date_dernier_velage"?: string | null;
    "prix_acquisition"?: number | null;
}
