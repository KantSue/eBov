import { ModePaiement } from '../enums/ModePaiement';
import { StatutRecette } from '../enums/StatutRecette';
import { TypeRecette } from '../enums/TypeRecette';
import { IClientResponse } from './ClientResponse';

export interface IRecetteResponse {
    "id": number;
    "type": TypeRecette;
    "date": string | null;
    "quantite": number | null;
    "prix_unitaire": number | null;
    "montant": number;

    "statut": StatutRecette;
    "mode_paiement": ModePaiement | null;
    "reference_paiement"?: string | null;

    "client_id": number;
    "client"?: IClientResponse;
    "campagne_id": number | null;
    "bovin_id": number | null;

    "qr_code": string | null;
    "signature": string | null;
    "document_signe"?: string;
    "cree_le": string | null;
}
