import { CategorieDepense } from '../enums/CategorieDepense';

export interface IDepenseRequest {
    "campagne_id"?: number | null;
    "categorie": CategorieDepense;
    "date": string;
    "montant": number | null;
    "description"?: string | null;
}
