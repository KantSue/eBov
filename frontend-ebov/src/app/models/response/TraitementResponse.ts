import { IBovinResponse } from './BovinResponse';
import { IIntrantResponse } from './IntrantResponse';
import { IProductionResponse } from './ProductionResponse';
import { IUtilisateurResponse } from './UtilisateurResponse';

export interface ITraitementResponse {
    "id": number;
    "date": string | null;
    "motif": string;
    "dose": string | null;

    "delai_attente_jours": number | null;
    "fin_delai_attente": string | null;
    "lait_ecarte_actuellement": boolean;

    "diagnostic"?: string | null;
    "cout": number;

    "bovin_id": number;
    "bovin"?: IBovinResponse;
    "intrant_id": number | null;
    "intrant"?: IIntrantResponse;
    "auteur"?: IUtilisateurResponse;

    "integrite"?: {
        "hash": string | null;
        "previous_hash": string | null;
        "coherente": boolean;
    };
    "cree_le": string | null;
}

export interface ICreationTraitementResponse {
    "donnees": ITraitementResponse;
    "productions_a_risque": IProductionResponse[];
}
