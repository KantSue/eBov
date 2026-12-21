import { TypeClient } from '../enums/TypeClient';

export interface IClientRequest {
    "nom": string;
    "type": TypeClient;
    "telephone"?: string | null;
    "adresse"?: string | null;
    "actif"?: boolean;
}
