import { CategorieIntrant } from '../enums/CategorieIntrant';

export interface IIntrantResponse {
    "id": number;
    "nom": string;
    "categorie": CategorieIntrant;
    "unite": string;

    "quantite_disponible": number;
    "seuil_alerte": number;
    "en_alerte": boolean;
    "delai_attente_lait_jours": number | null;

    "cout_unitaire_moyen"?: number;
    "valeur_stock"?: number;
}
