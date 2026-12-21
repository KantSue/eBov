import { StatutBovin } from '../enums/StatutBovin';

export interface IFiltreBovinRequest {
    "recherche"?: string;
    "statut"?: StatutBovin;
    "race"?: string;
    "unite_production_id"?: number;
    "presents"?: boolean;
    "en_lactation"?: boolean;
}
