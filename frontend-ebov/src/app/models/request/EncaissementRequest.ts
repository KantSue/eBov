import { ModePaiement } from '../enums/ModePaiement';

export interface IEncaissementRequest {
    "mode_paiement": ModePaiement;
    "reference_paiement"?: string | null;
}
