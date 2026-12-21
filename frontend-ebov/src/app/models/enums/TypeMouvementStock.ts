export enum TypeMouvementStock {
    INITIAL = 'initial',
    ENTREE = 'entree',
    SORTIE = 'sortie',
    CONSOMMATION = 'consommation',
    AJUSTEMENT = 'ajustement',
}

export const MOUVEMENTS_SAISISSABLES = [
    TypeMouvementStock.ENTREE,
    TypeMouvementStock.SORTIE,
    TypeMouvementStock.CONSOMMATION,
    TypeMouvementStock.AJUSTEMENT,
];
