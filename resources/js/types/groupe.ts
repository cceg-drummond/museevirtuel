// Types des choix proposés à la création d'un groupe (page Groupes/Create et page de gestion).

export type EtudiantChoix = {
    id: number;
    prenom: string;
    nom: string;
};

export type ThematiqueChoix = {
    id: number;
    nom: string;
    periode_historique: string | null;
};

export type TemoinChoix = {
    id: number;
    prenom: string;
    nom: string;
    thematique_ids: number[];
};
