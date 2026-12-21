import { StatutCampagne } from '../enums/StatutCampagne';
import { TypeProduction } from '../enums/TypeProduction';

export interface ICampagneRequest {
    "unite_production_id": number | null;
    "nom": string;
    "type_production": TypeProduction;

    "date_debut": string;
    "date_fin_prevue": string;

    "statut": StatutCampagne;
    "objectif_litres"?: number | null;
}
