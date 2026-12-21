export interface IMargeResponse {
    "recettes": number;
    "depenses": number;
    "marge": number;
}

export interface IDepensesParCategorieResponse {
    "categories": Record<string, number>;
}

export interface ILigneClassementResponse {
    "campagne": string;
    "marge": number;
    "litres_collectables": number;
    "marge_par_litre": number | null;
}

export interface IClassementCampagnesResponse {
    "campagnes": ILigneClassementResponse[];
}
