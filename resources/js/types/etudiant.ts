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

type CoursElement = { id: number; code: string };

type ElementProjet = {
    cle: string;
    cours: CoursElement;
    classe_id: number;
    groupe_id: number;
    type_projet_id: number;
    projet: string;
};

export type ElementAFaire =
    | (ElementProjet & { type: 'retard'; date: string | null })
    | (ElementProjet & { type: 'vote'; votes_pour: number; membres: number })
    | (ElementProjet & { type: 'tache'; titre: string })
    | {
          type: 'etape';
          cle: string;
          cours: CoursElement;
          etape_id: number;
          semaine: number;
          titre: string;
      };

// Types des props de la page Mes cours (Etudiant/Cours/Index).

export type CoursEtudiant = {
    id: number;
    nom_cours: string;
    code: string;
    groupe: string;
    enseignant: { prenom: string; nom: string };
    classe_id: number | null;
    mon_groupe: { id: number; numero: number | null } | null;
    temoin: { prenom: string; nom: string } | null;
    projets: string[];
    echeancier: { faites: number; total: number };
};

// Types des props de la page Mes références (Etudiant/References/Index).

export type ReferenceEtudiant = {
    id: number;
    titre: string;
    auteurs: { prenom: string; nom: string }[] | null;
    annee: number | null;
    type_source: string | null;
    url: string | null;
    doi: string | null;
    publication: string | null;
    ordre: number;
    est_depuis_zotero: boolean;
};

export type ZoteroConfig = {
    configure: boolean;
    synchronise_le: string | null;
};

// Types de l'échéancier étudiant (Classes/Show et Etudiant/Echeancier/*).

export type EtapeEcheancierEtudiant = {
    id: number;
    semaine: number;
    etape: string;
    is_done: boolean;
    ordre: number;
    etudiant_done: boolean;
};

// Types des pages Mes projets (Etudiant/Projets/*).

export type CoursProjetsEtudiant = {
    id: number;
    nom_cours: string;
    code: string;
    groupe: string;
    projets_count: number;
};

// Types de la page Mes groupes (Etudiant/Groupes/Index).

export type CoursGroupeEtudiant = {
    id: number;
    nom_cours: string;
    code: string;
    groupe: string;
    classe_id: number | null;
    mon_groupe: {
        id: number;
        classe_id: number;
        numero: number | null;
        membres: { id: number; prenom: string; nom: string }[];
        temoin: { prenom: string; nom: string } | null;
        taches_a_faire: number;
    } | null;
};

export type ProjetPublic = {
    id: number;
    nom: string;
    description: string | null;
    type: 'standard' | 'musee';
};

export type CoursEcheancierEtudiant = {
    id: number;
    nom_cours: string;
    code: string;
    groupe: string;
    etapes_count: number;
    etapes_faites_count: number;
};
