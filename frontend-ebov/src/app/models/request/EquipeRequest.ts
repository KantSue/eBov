import { Role } from '../enums/Role';

export interface IEquipeRequest {
    "nom": string;
    "email": string;
    "telephone"?: string | null;
    "role": Role;
    "actif"?: boolean;

    "password"?: string;
    "password_confirmation"?: string;
}
