import { Role } from '../enums/Role';
import { IExploitationResponse } from './ExploitationResponse';

export interface IUtilisateurResponse {
    "id": number;
    "nom": string;
    "email": string;
    "role": Role;
    "actif": boolean;
    "exploitation_id": number | null;

    "telephone"?: string | null;
    "exploitation"?: IExploitationResponse;
    "cree_le": string | null;
}
