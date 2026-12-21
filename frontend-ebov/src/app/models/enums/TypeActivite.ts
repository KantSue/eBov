export enum TypeActivite {
    ALIMENTATION = 'alimentation',
    VACCINATION = 'vaccination',
    CHALEUR = 'chaleur',
    INSEMINATION = 'insemination',
    DIAGNOSTIC_GESTATION = 'diagnostic_gestation',
    VELAGE = 'velage',
    TARISSEMENT = 'tarissement',
    PESEE = 'pesee',
    NETTOYAGE = 'nettoyage',
    ENTRETIEN = 'entretien',
    AUTRE = 'autre',
}

export const TYPES_INDIVIDUELS = [
    TypeActivite.VACCINATION,
    TypeActivite.CHALEUR,
    TypeActivite.INSEMINATION,
    TypeActivite.DIAGNOSTIC_GESTATION,
    TypeActivite.VELAGE,
    TypeActivite.TARISSEMENT,
    TypeActivite.PESEE,
];
