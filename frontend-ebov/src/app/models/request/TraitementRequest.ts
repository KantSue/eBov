export interface ITraitementRequest {
    "bovin_id": number | null;
    "campagne_id"?: number | null;
    "intrant_id"?: number | null;
    "date": string;
    "motif": string;

    "diagnostic"?: string | null;
    "dose"?: string | null;
    "cout"?: number | null;

    "quantite_utilisee"?: number | null;
    "delai_attente_jours"?: number | null;
}
