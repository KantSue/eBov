import { EtatUniteProduction } from '../enums/EtatUniteProduction';
import { TypeUniteProduction } from '../enums/TypeUniteProduction';

export interface IUniteProductionRequest {
    "code": string;
    "nom": string;
    "type": TypeUniteProduction;
    "capacite"?: number | null;
    "superficie_ha"?: number | null;
    "localisation"?: string | null;
    "etat": EtatUniteProduction;
    "date_creation": string;
}
