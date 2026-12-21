import { SexeBovin } from '../enums/SexeBovin';
import { StatutBovin } from '../enums/StatutBovin';
import { IUniteProductionResponse } from './UniteProductionResponse';

export interface IBovinResponse {
    "id": number;
    "numero_boucle": string;
    "nom": string | null;
    "race": string;
    "sexe": SexeBovin;
    "statut": StatutBovin;
    "date_naissance": string | null;

    "age_mois": number | null;
    "rang_lactation": number;
    "date_dernier_velage": string | null;

    "jours_lactation": number | null;
    "unite_production_id": number;
    "unite_production"?: IUniteProductionResponse;
    "mere_id": number | null;

    "sous_delai_attente"?: boolean;
    "cree_le": string | null;
}
