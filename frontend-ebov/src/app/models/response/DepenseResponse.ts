import { CategorieDepense } from '../enums/CategorieDepense';

export interface IDepenseResponse {
    "id": number;
    "categorie": CategorieDepense;
    "date": string | null;
    "montant": number;
    "description": string | null;

    "campagne_id": number | null;
    "activite_id": number | null;
    "traitement_id": number | null;

    "generee_automatiquement": boolean;
    "cree_le": string | null;
}
