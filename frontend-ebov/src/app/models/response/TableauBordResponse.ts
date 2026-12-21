import { IMargeResponse, ILigneClassementResponse } from './FinanceResponse';

export interface IAlerteStockResponse {
    "id": number;
    "nom": string;
    "quantite_disponible": number;
    "seuil_alerte": number;
    "unite": string;
}

export interface IActiviteRecenteResponse {
    "id": number;
    "type": string;
    "date": string;
    "description": string | null;
    "bovin": string | null;
    "responsable": string | null;
}

export interface IProductionJourResponse {
    "date": string;
    "litres_collectables": number;
    "litres_ecartes": number;
}

export interface ITableauBordResponse {
    "calcule_a": string;

    "troupeau": {
        "effectif": number;
        "en_lactation": number;
        "gestantes": number;
        "veaux": number;
    };

    "production": {
        "litres_aujourdhui": number;
        "litres_collectables_aujourdhui": number;
        "litres_ecartes_aujourdhui": number;
        "litres_mois": number;
        "moyenne_par_vache": number;
        "vaches_traites": number;
    };

    "production_quotidienne": IProductionJourResponse[];

    "campagnes_actives": number;
    "unites_production": number;

    "stocks": {
        "references": number;
        "en_alerte": number;
        "valeur_estimee": number;
    };

    "finances": IMargeResponse;
    "depenses_par_categorie": Record<string, number>;
    "meilleures_campagnes": ILigneClassementResponse[];

    "alertes": {
        "stocks_critiques": IAlerteStockResponse[];
        "animaux_sous_delai_attente": number;
        "integrite": boolean;
    };

    "activites_recentes": IActiviteRecenteResponse[];
}

export interface IEnveloppeTableauBordResponse {
    "donnees": ITableauBordResponse;
}
