import { IBovinResponse } from './BovinResponse';
import { ICoutAlimentaireAnimalResponse } from './CoutAlimentaireResponse';
import { IProductionResponse } from './ProductionResponse';
import { ITraitementResponse } from './TraitementResponse';

export interface IDossierBovinResponse {
    "bovin": IBovinResponse;
    "sous_delai_attente": boolean;
    "productions_recentes": IProductionResponse[];
    "traitements": ITraitementResponse[];
    "descendants": IBovinResponse[];
    "alimentation"?: ICoutAlimentaireAnimalResponse;
}
