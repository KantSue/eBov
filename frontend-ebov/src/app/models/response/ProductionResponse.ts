import { MomentTraite } from '../enums/MomentTraite';
import { IBovinResponse } from './BovinResponse';
import { IUtilisateurResponse } from './UtilisateurResponse';

export interface IProductionResponse {
    "id": number;
    "date": string | null;
    "moment": MomentTraite;
    "litres": number;
    "lait_ecarte": boolean;
    "motif_ecart": string | null;

    "annulee": boolean;
    "annulee_le": string | null;

    "taux_matiere_grasse": number | null;
    "taux_proteine": number | null;

    "bovin_id": number;
    "bovin"?: IBovinResponse;
    "campagne_id": number;
    "trayeur"?: IUtilisateurResponse;

    "scellee": boolean;
    "integrite"?: {
        "hash": string | null;
        "previous_hash": string | null;
        "coherente": boolean;
        "donnees_scellees": Record<string, unknown>;
    };
    "cree_le": string | null;
}

export interface IVolumeDuJourResponse {
    "date": string;
    "litres_collectables": number;
}
