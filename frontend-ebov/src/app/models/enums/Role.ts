export enum Role {
    SUPER_ADMIN = 'super_admin',
    GERANT = 'gerant',
    RESPONSABLE_ELEVAGE = 'responsable_elevage',
    TRAYEUR = 'trayeur',
    VETERINAIRE = 'veterinaire',
    COMPTABLE = 'comptable',
}

export const ROLES_ADMINISTRATEURS = [Role.SUPER_ADMIN, Role.GERANT];

export const ROLES_FINANCIERS = [Role.SUPER_ADMIN, Role.GERANT, Role.COMPTABLE];

export const ROLES_ELEVEURS = [Role.SUPER_ADMIN, Role.GERANT, Role.RESPONSABLE_ELEVAGE];

export const ROLES_TRAITE = [
    Role.SUPER_ADMIN,
    Role.GERANT,
    Role.RESPONSABLE_ELEVAGE,
    Role.TRAYEUR,
];

export const ROLES_SOIGNANTS = [
    Role.SUPER_ADMIN,
    Role.GERANT,
    Role.RESPONSABLE_ELEVAGE,
    Role.VETERINAIRE,
];

export const ROLES_COMMERCIAUX = [
    Role.SUPER_ADMIN,
    Role.GERANT,
    Role.COMPTABLE,
    Role.RESPONSABLE_ELEVAGE,
];

export const ROLES_ASSIGNABLES = [
    Role.GERANT,
    Role.RESPONSABLE_ELEVAGE,
    Role.TRAYEUR,
    Role.VETERINAIRE,
    Role.COMPTABLE,
];
