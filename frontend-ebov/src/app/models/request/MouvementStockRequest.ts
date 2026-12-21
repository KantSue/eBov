import { TypeMouvementStock } from '../enums/TypeMouvementStock';

export interface IMouvementStockRequest {
    "type": TypeMouvementStock;

    "quantite": number | null;

    "cout_unitaire"?: number | null;
    "date"?: string | null;
    "date_peremption"?: string | null;

    "motif"?: string | null;
    "campagne_id"?: number | null;
    "activite_id"?: number | null;
}
