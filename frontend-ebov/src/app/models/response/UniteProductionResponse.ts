import { EtatUniteProduction } from '../enums/EtatUniteProduction';
import { TypeUniteProduction } from '../enums/TypeUniteProduction';

export interface IUniteProductionResponse {
    "id": number;
    "code": string;
    "nom": string;
    "type": TypeUniteProduction;
    "capacite": number | null;
    "superficie_ha": number | null;
    "localisation": string | null;
    "etat": EtatUniteProduction;
    "date_creation": string | null;

    "effectif"?: number;
    "places_restantes"?: number | null;
}
