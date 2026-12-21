export interface IVerificationResponse {
    "authentique": boolean;
    "message": string;

    "controles"?: {
        "signature": boolean;
        "chainage": boolean;
    };

    "bon"?: {
        "exploitation": string;
        "date": string;
        "type": string;
        "quantite": number | null;
        "prix_unitaire": number | null;
        "montant": number;
    };

    "preuve"?: {
        "document_signe": string;
        "signature": string | null;
        "cle_publique": string | null;
    };
}
