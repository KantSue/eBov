import { TypeRecette } from '../enums/TypeRecette';

export interface IRecetteRequest {
    "client_id": number | null;
    "campagne_id"?: number | null;
    "bovin_id"?: number | null;
    "type": TypeRecette;
    "date": string;

    "quantite"?: number | null;
    "prix_unitaire"?: number | null;

    "montant"?: number | null;
}
