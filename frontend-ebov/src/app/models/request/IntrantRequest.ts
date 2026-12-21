import { CategorieIntrant } from '../enums/CategorieIntrant';

export interface IIntrantRequest {
    "nom": string;
    "categorie": CategorieIntrant;
    "unite": string;
    "seuil_alerte"?: number | null;
    "delai_attente_lait_jours"?: number | null;
}
