# Plan — Refonte de l'accueil étudiant (issue #36, maquette A · Ma semaine)

Branche : `36-reformer-accueil-etudiant`
Maquette : https://claude.ai/artifact/TRTQz3speVVpoVoSyVnmsS#a
Issue : « Implémenter une interface facile à comprendre et orientée utilisateur, pour faciliter l'usage et l'accessibilité aux étudiants. »

## Décisions (1er déc. 2026)

- Maquette **A · Ma semaine** retenue : une action prioritaire en tête, liste « À faire », visios, cartes de cours.
- **Pas de statut de projet** sur les cartes de cours (une carte sert à entrer dans le cours ; ce qui demande une action va dans « À faire »).
- Même coquille que l'enseignant (#35) : en-tête avec menu profil, fil d'Ariane, sidebar par groupes.
- **Pas de liste des cours sur l'accueil** : les cartes de cours vont sur une page « Mes cours » dédiée (entrée de sidebar).
- Écarts maquette / données ci-dessous : propositions validées.
- Vouvoiement, comme dans la maquette.
- Travail en **mini-tâches** : une à la fois, l'utilisateur vérifie et commite avant la suivante.

## Écarts entre la maquette et les données réelles

Propositions validées le 1er déc. 2026 :

| Maquette | Réalité dans le code | Proposition |
|---|---|---|
| Étapes d'échéancier datées (« avant jeu. 3 déc. ») | `echeancier_etapes` n'a qu'un numéro de `semaine` (1–15), aucune date | Afficher « Semaine N ». La seule vraie date est la remise du projet (`typeProjet.date_remise ?? projet.date_remise`) |
| « Votre enseignante a renvoyé l'introduction » | `ProjetRenvoi` = renvois bibliographiques (notes de référence), pas un retour de l'enseignant. Les commentaires (`ProjetCommentaire`) n'ont pas de suivi « lu » | Retirer de « À faire » pour l'instant |
| Badge « 2 nouveaux messages » sur Échanges | `groupe_echanges` n'a pas de suivi « lu » | Pas de compteur : afficher la date du dernier message |
| « Vote de remise : votre vote est attendu » | `ProjetVoteRemise` + `RemiseProjetService::voter()` existent | À confirmer à la mini-tâche 4 : quand un vote est-il « en attente » pour l'étudiant ? |

## Sources des données

- **Prochaine étape** : projet non remis dont la date de remise est la plus proche (via `statutActuel()`, le statut stocké peut être périmé) + première étape d'échéancier non cochée par l'étudiant (`EcheancierEtudiantProgress`) dans ce cours.
- **À faire** : étapes d'échéancier non cochées (les plus proches par semaine/ordre), tâches de groupe assignées à l'étudiant et non terminées (`GroupeTache.assigne_a`, `completed_at` nul), projets en retard, votes de remise en attente.
- **Page Mes cours** (hors accueil) : données de la prop `cours` actuelle + groupe de l'étudiant, projet, aîné jumelé, avancement de l'échéancier (étapes cochées / total).
- **Visios** : prop `prochainesVisios` existante (bouton « Rejoindre » si `started_at`).
- **Mes références** : prop existante, sort de l'accueil vers sa propre page.

## Mini-tâches

| # | Mini-tâche | État |
|---|---|---|
| 1 | Squelette de l'accueil (`Cours/Index.vue`) : salutation + date, fil d'Ariane « Accueil » ; anciennes sections gardées en dessous le temps de la migration | Fait, à valider |
| 2 | Encadré « Prochaine étape » : prop `prochaineEtape` + composant + boutons « Continuer mon projet » / « Écrire à l'aîné » + état vide + tests Pest | Fait, à valider |
| 3 | Liste « À faire » : prop `aFaire` (étapes d'échéancier, tâches de groupe, retards, votes de remise en attente — règle du vote vérifiée ici) + composant + tests Pest | Fait, à valider |
| 4 | « Prochaines visioconférences » au format de la maquette (encadré de date, Rejoindre) ; retrait de l'ancienne section | Fait, à valider |
| 5 | Structure de la sidebar étudiant : groupes Général / Mes études / Mon équipe / Diffusion (entrées ajoutées au fil des pages ; l'arborescence des cours reste jusqu'à l'étape 12) | Fait, à valider |
| 6 | Page « Mes cours » : cartes de cours (groupe, projet, aîné, avancement de l'échéancier, raccourcis Projet / Échéancier / Échanges, sans statut) + tests Pest ; retrait de la liste des cours de l'accueil | Fait, à valider |
| 7 | Page « Mes références » (route, contrôleur, page) ; retrait de la section de l'accueil + tests Pest | Fait, à valider |
| 8 | Page « Mon échéancier » : une carte par cours → « Consulter l'échéancier » (page du cours, étapes par semaine, cases à cocher via la route `toggle-etudiant` existante) | Fait, à valider |
| 9 | Page « Mes projets » : une carte par cours (nombre de projets disponibles) → « Consulter les projets » (cartes ProjetCard du groupe de l'étudiant) ; carte de cours partagée avec l'échéancier ; retrait de la section de l'accueil | Fait, à valider |
| 10 | Page « Mes groupes » : une carte par cours (groupe, membres, aîné, mes tâches à faire) → « Consulter mon groupe » (page groupe existante) ou « Créer un groupe » ; groupe « Mon équipe » dans la sidebar | Fait, à valider |
| 11 | Pages « Échanges » et « Visioconférences » étudiant (listes ; la gestion reste dans le groupe / le cours) ; listes partagées avec l'enseignant (ListeConversations, TableauVisios) | Fait, à valider |
| 12 | Retirer l'arborescence des cours de la sidebar étudiant | Fait, à valider |
| 13 | Validation : tests, Pint, types, lint, essai manuel (sans cours, cours verrouillé, sombre, mobile, clavier) | |

## Points ouverts

- Accessibilité (objectif de l'issue) : cibles de 44 px pour les actions principales, statuts en texte + icône (pas seulement en couleur), ordre de tabulation, `aria-current` dans la sidebar.
