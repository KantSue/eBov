import { ActionAudit } from '../enums/ActionAudit';
import { Role } from '../enums/Role';

export interface ILigneAuditResponse {
    "id": number;
    "action": ActionAudit;
    "entite": string | null;
    "entite_id": number | null;
    "auteur": {
        "id": number;
        "nom": string;
        "role": Role;
    } | null;
    "adresse_ip": string | null;
    "date": string | null;
}

export interface IDetailLigneAuditResponse extends ILigneAuditResponse {
    "anciennes_valeurs": Record<string, unknown> | null;
    "nouvelles_valeurs": Record<string, unknown> | null;
    "empreinte": string | null;
    "empreinte_precedente": string | null;
}

export interface IListeAuditResponse {
    "data": ILigneAuditResponse[];
    "meta": {
        "page_courante": number;
        "par_page": number;
        "total": number;
    };
}
