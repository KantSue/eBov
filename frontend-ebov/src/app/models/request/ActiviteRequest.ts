import { TypeActivite } from '../enums/TypeActivite';

export interface IActiviteRequest {
    "campagne_id": number | null;
    "bovin_id"?: number | null;
    "type": TypeActivite;
    "date": string;
    "description"?: string | null;
    "valeur_numerique"?: number | null;
    "cout"?: number | null;

    "intrant_id"?: number | null;
    "quantite"?: number | null;
}
