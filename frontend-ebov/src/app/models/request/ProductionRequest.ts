import { MomentTraite } from '../enums/MomentTraite';

export interface IProductionRequest {
    "campagne_id": number | null;
    "bovin_id": number | null;
    "date": string;
    "moment": MomentTraite;
    "litres": number | null;

    "taux_matiere_grasse"?: number | null;
    "taux_proteine"?: number | null;
}
