import { TypeActivite } from '../enums/TypeActivite';
import { IBovinResponse } from './BovinResponse';
import { ICampagneResponse } from './CampagneResponse';
import { IUtilisateurResponse } from './UtilisateurResponse';

export interface IActiviteResponse {
    "id": number;
    "type": TypeActivite;
    "date": string | null;
    "description": string | null;
    "valeur_numerique": number | null;

    "cout"?: number;
    "campagne_id": number;
    "campagne"?: ICampagneResponse;
    "bovin_id": number | null;
    "bovin"?: IBovinResponse;
    "user_id": number | null;
    "responsable"?: IUtilisateurResponse;
    "cree_le": string | null;

    "intrant_id": number | null;
    "intrant"?: { "id": number; "nom": string; "unite": string } | null;
    "quantite": number | null;
    "animaux_nourris"?: number;
}
