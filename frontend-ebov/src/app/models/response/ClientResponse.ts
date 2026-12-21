import { TypeClient } from '../enums/TypeClient';

export interface IClientResponse {
    "id": number;
    "nom": string;
    "type": TypeClient;
    "adresse": string | null;
    "actif": boolean;

    "telephone"?: string | null;
    "recettes_count"?: number;
}
