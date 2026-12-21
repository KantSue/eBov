export interface IInscriptionRequest {
    "exploitation_nom": string;
    "exploitation_adresse"?: string | null;
    "exploitation_nif"?: string | null;
    "exploitation_telephone"?: string | null;

    "nom": string;
    "email": string;
    "telephone"?: string | null;

    "password": string;
    "password_confirmation": string;
}
