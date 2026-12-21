import { CategorieDepense } from '../enums/CategorieDepense';

export interface IFiltreDepenseRequest {
    "categorie"?: CategorieDepense;
    "campagne_id"?: number;
    "depuis"?: string;
    "jusqua"?: string;

    "saisies_manuelles"?: boolean;
}
