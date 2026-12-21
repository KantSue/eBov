const LIBELLES: Record<string, string> = {
    super_admin: 'Super-administrateur',
    gerant: 'Gérant',
    responsable_elevage: "Responsable d'élevage",
    trayeur: 'Trayeur',
    veterinaire: 'Vétérinaire',
    comptable: 'Comptable',

    veau: 'Veau',
    genisse: 'Génisse',
    gestante: 'Gestante',
    en_lactation: 'En lactation',
    tarie: 'Tarie',
    reformee: 'Réformée',
    vendue: 'Vendue',
    morte: 'Morte',

    F: 'Femelle',
    M: 'Mâle',

    etable: 'Étable',
    paturage: 'Pâturage',
    nurserie: 'Nurserie',
    salle_traite: 'Salle de traite',

    active: 'Active',
    maintenance: 'Maintenance',
    inactive: 'Inactive',
    suspendue: 'Suspendue',

    lait: 'Lait',
    viande: 'Viande',
    mixte: 'Mixte',
    animal: 'Animal',
    fumier: 'Fumier',

    planifiee: 'Planifiée',
    en_cours: 'En cours',
    cloturee: 'Clôturée',
    annulee: 'Annulée',

    alimentation: 'Alimentation',
    vaccination: 'Vaccination',
    chaleur: 'Chaleur',
    insemination: 'Insémination',
    diagnostic_gestation: 'Diagnostic de gestation',
    velage: 'Vêlage',
    tarissement: 'Tarissement',
    pesee: 'Pesée',
    nettoyage: 'Nettoyage',
    entretien: 'Entretien',
    autre: 'Autre',

    matin: 'Matin',
    soir: 'Soir',

    aliment: 'Aliment',
    medicament: 'Médicament',
    vaccin: 'Vaccin',
    semence: 'Semence',
    consommable: 'Consommable',

    initial: 'Stock initial',
    entree: 'Entrée',
    sortie: 'Sortie',
    consommation: 'Consommation',
    ajustement: 'Ajustement',

    laiterie: 'Laiterie',
    collecteur: 'Collecteur',
    particulier: 'Particulier',

    brouillon: 'Brouillon',
    emise: 'Émise',
    payee: 'Payée',

    especes: 'Espèces',
    mobile_money: 'Mobile money',
    virement: 'Virement',
    cheque: 'Chèque',

    main_doeuvre: "Main-d'œuvre",
    energie: 'Énergie',
    materiel: 'Matériel',
    transport: 'Transport',

    creation: 'Création',
    modification: 'Modification',
    suppression: 'Suppression',
    connexion: 'Connexion',
    deconnexion: 'Déconnexion',
    acces_refuse: 'Accès refusé',

    productions: 'Traites',
    traitements: 'Soins',
    recettes: 'Ventes',
    journal_audit: "Journal d'audit",
};

export function libelleDe(valeur: string | null | undefined): string {
    if (valeur == null || valeur === '') {
        return '';
    }
    return LIBELLES[valeur] ?? valeur;
}

function grouper(valeur: number, maxDecimales: number): string {
    return valeur
        .toLocaleString('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: maxDecimales })
        .replace(/ | /g, ' ');
}

export function formatAr(montant: number | null | undefined): string {
    if (montant == null) {
        return '—';
    }
    return `${grouper(Math.round(montant), 0)} Ar`;
}

export function formatNombre(valeur: number | null | undefined): string {
    if (valeur == null) {
        return '—';
    }
    return grouper(valeur, 1);
}

export function formatLitres(valeur: number | null | undefined): string {
    if (valeur == null) {
        return '—';
    }
    return `${grouper(valeur, 2)} L`;
}
