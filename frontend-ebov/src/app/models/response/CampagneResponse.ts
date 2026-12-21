import { StatutCampagne } from '../enums/StatutCampagne';
import { TypeProduction } from '../enums/TypeProduction';
import { IResultatCampagneResponse } from './ResultatCampagneResponse';
import { IUniteProductionResponse } from './UniteProductionResponse';

export interface ICampagneResponse {
    "id": number;
    "nom": string;
    "type_production": TypeProduction;
    "statut": StatutCampagne;
    "date_debut": string | null;
    "date_fin_prevue": string | null;
    "date_fin_reelle": string | null;
    "objectif_litres": number | null;
    "unite_production_id": number;

    "unite_production"?: IUniteProductionResponse;
    "productions_count"?: number;
    "activites_count"?: number;
    "resultat"?: IResultatCampagneResponse;
}
