import { ActionAudit } from '../enums/ActionAudit';

export interface IFiltreAuditRequest {
    "action"?: ActionAudit;
    "entite_type"?: string;
    "entite_id"?: number;
    "user_id"?: number;
    "depuis"?: string;
    "jusqua"?: string;
}
