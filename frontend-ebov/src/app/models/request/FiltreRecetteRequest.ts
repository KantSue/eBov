import { StatutRecette } from '../enums/StatutRecette';
import { TypeRecette } from '../enums/TypeRecette';

export interface IFiltreRecetteRequest {
    "client_id"?: number;
    "statut"?: StatutRecette;
    "type"?: TypeRecette;
    "date_debut"?: string;
    "date_fin"?: string;
}
