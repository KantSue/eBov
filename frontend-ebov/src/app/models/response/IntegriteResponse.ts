import { ChaineIntegrite } from '../enums/ChaineIntegrite';

export interface IRapportChaineResponse {
    "total": number;
    "intacte": boolean;
    "lignes_modifiees": number[];
    "maillons_rompus": number[];
}

export interface IEtatIntegriteResponse {
    "intact": boolean;
    "chaines": Record<ChaineIntegrite, IRapportChaineResponse>;
    "verifie_le": string;
}

export interface IDetailChaineResponse {
    "chaine": ChaineIntegrite;
    "rapport": IRapportChaineResponse;
}

export interface IScellementResponse {
    "date": string;
    "racine": string;
    "nombre_feuilles": number;
    "signature": string | null;
}
