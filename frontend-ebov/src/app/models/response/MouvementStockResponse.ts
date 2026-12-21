import { TypeMouvementStock } from '../enums/TypeMouvementStock';
import { IIntrantResponse } from './IntrantResponse';

export interface IMouvementStockResponse {
    "id": number;
    "type": TypeMouvementStock;
    "quantite": number;

    "effet": number;
    "quantite_apres": number;
    "cout_unitaire": number | null;
    "date": string;
    "motif": string | null;
    "auteur": string | null;
}

export interface IApplicationMouvementResponse {
    "mouvement": Pick<IMouvementStockResponse, 'id' | 'type' | 'quantite' | 'quantite_apres' | 'date' | 'motif'>;
    "intrant": IIntrantResponse;
}
