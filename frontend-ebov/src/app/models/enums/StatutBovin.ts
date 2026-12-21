export enum StatutBovin {
    VEAU = 'veau',
    GENISSE = 'genisse',
    GESTANTE = 'gestante',
    EN_LACTATION = 'en_lactation',
    TARIE = 'tarie',
    REFORMEE = 'reformee',
    VENDUE = 'vendue',
    MORTE = 'morte',
}

export const STATUTS_SORTIS = [StatutBovin.VENDUE, StatutBovin.MORTE, StatutBovin.REFORMEE];
