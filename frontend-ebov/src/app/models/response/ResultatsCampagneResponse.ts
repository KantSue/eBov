import { ICampagneResponse } from './CampagneResponse';
import { IResultatCampagneResponse } from './ResultatCampagneResponse';

export interface IResultatsCampagneResponse {
    "campagne": ICampagneResponse;
    "resultats": IResultatCampagneResponse;
}
