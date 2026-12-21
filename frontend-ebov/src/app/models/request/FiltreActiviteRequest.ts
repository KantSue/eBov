import { TypeActivite } from '../enums/TypeActivite';

export interface IFiltreActiviteRequest {
    "recherche"?: string;
    "type"?: TypeActivite;
    "campagne_id"?: number;
    "bovin_id"?: number;
    "unite_production_id"?: number;
    "user_id"?: number;
    "date_debut"?: string;
    "date_fin"?: string;
}
