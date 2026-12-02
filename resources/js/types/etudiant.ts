// Types des props de la page d'accueil étudiant (Cours/Index).

export type ProchaineEtape = {
    titre: string | null;
    type_projet: { id: number; nom: string };
    date_remise: string | null;
    statut: 'en_cours' | 'en_retard';
    cours: { id: number; code: string; nom_cours: string };
    classe_id: number;
    groupe_id: number;
    temoin: { prenom: string; nom: string } | null;
    etape: { semaine: number; etape: string } | null;
};
