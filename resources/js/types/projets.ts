// Types de la carte d'un projet (ProjetCard), partagés par les listes de projets d'un groupe.

export type StatutProjet =
    | 'en_cours'
    | 'remis'
    | 'en_retard'
    | 'remis_en_retard';

export type StatutPublication = 'brouillon' | 'soumis' | 'approuve' | 'rejete';

export type ProjetCardData = {
    typeProjet: {
        id: number;
        nom: string;
        description: string | null;
        type: 'standard' | 'musee';
        accessible: boolean;
    };
    projet: {
        id: number;
        titre_projet: string | null;
        completion: number;
        statut: StatutProjet;
        statut_publication: StatutPublication | null;
    } | null;
    statut: StatutProjet;
    conclusions: {
        etudiant: { id: number; prenom: string; nom: string };
        a_redige: boolean;
    }[];
};
