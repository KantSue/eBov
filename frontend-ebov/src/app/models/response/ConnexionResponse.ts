import { IUtilisateurResponse } from './UtilisateurResponse';

export interface IConnexionResponse {
    "utilisateur": IUtilisateurResponse;
    "token": string;
}
