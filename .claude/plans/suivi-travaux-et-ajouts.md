# Plan — Suivi des travaux et boutons « Ajouter » (issue #44)

Branche : `44-ameliorer-navigation-nouvelles-options`

## Décisions

- La page `Enseignant/Projets` (liste des `ProjetRecherche`) s'appelle **« Suivi des travaux »**.
- Option A : on renomme **uniquement les libellés** ; aucun renommage de classe, de fichier, de route ni de table.
- Les libellés « type de projet » des pages TypeProjet et des autres pages **ne changent pas**
  (décision du 2026-12-09 : ancienne mini-tâche 2 « type de projet » → « projet » abandonnée).
- Bouton « Ajouter » sur 5 pages : Classes, Groupes de projets, Suivi des travaux (→ nouveau projet),
  Thématiques, Visioconférences. Aînés et Gabarits restent sans bouton.

## Mini-tâches

Une à la fois ; arrêt après chacune pour vérification et commit.

### Volet 1 — Vocabulaire

**1. Page « Suivi des travaux »**
✅ Fait : `sidebar.projects_all`, `breadcrumbs.projects`, `enseignant.projets.title` / `subtitle`
→ « Suivi des travaux » ; colonne « Titre » → « Sujet du groupe » ; colonne « Type de projet » inchangée.
Route `enseignant.projets.index` inchangée.

~~2. Pages TypeProjet~~ et ~~3. Autres mentions de « type de projet »~~ : abandonnées.

### Volet 2 — Boutons « Ajouter »

~~4. Thématiques~~ : rien à faire, le bouton « Nouvelle thématique » existe déjà dans `SectionThematiques.vue`.

**5. Service des cours à choisir** ✅
- `App\Services\OptionsCoursEnseignant::pour(User)` : cours de l'enseignant (id, nom_cours, code, groupe)
  triés par nom, avec leurs classes (id, numero, nom) triées par numéro.
- Test : `tests/Feature/Services/OptionsCoursEnseignantTest.php`.
- Le branchement dans chaque contrôleur (prop `cours`) se fait dans les mini-tâches 6 à 9, avec son test de page.

**6. Classes** ✅
- Composant `components/classes/DialogueCreationClasse.vue` (prop `coursId` ou `coursOptions`), utilisé par
  `Cours/Show.vue` (cours imposé) et `Enseignant/Classes/Index.vue` (select des cours + bouton « Nouvelle classe »).
- `ClasseController::index` fournit la prop `cours` via `OptionsCoursEnseignant::ObtenirCoursParEnseignant()`.
- Tests : `ClasseIndexEnseignantTest` (prop `cours`, création depuis la page Classes).

**7. Visioconférences** ✅
- Composant `components/classes/DialogueCreationVisio.vue` (prop `coursId` ou `coursOptions`) : selects Cours
  et Groupe (groupes du cours choisi, regroupés par classe, « Tous les groupes du cours » par défaut).
- `OptionsCoursEnseignant::ObtenirCoursAvecGroupesParEnseignant()` : classes avec groupes numérotés.
- `TableauVisios.vue` : slot `actions` dans l'en-tête ; bouton « Nouvelle visioconférence » sur `Enseignant/Visios/Index.vue`.
- `Cours/Show.vue` utilise le composant (cours imposé, groupes non chargés : « Tous les groupes » seulement, comme avant).
- Tests : `VisiosEnseignantTest`, `OptionsCoursEnseignantTest`.

**7b. Validation serveur des clés étrangères, un cas par route** ✅
- Classe depuis la page du cours : `POST /cours/{cours}/classes` + `SaveClasseRequest` (liaison de route 404, `CoursPolicy::update` 403, numéro unique). Tests dans `ClasseTest`.
- Classe depuis la page de gestion : `POST /enseignant/classes` (`enseignant.classes.store`, `storeGestion`) + `StoreClasseGestionRequest`
  (`cours_id` requis et appartenant à l'enseignant, numéro unique dans le cours choisi). Création commune : `App\Actions\CreerClasse`. Tests dans `ClasseIndexEnseignantTest`.
- Visio depuis la page du cours : `POST /cours/{cours}/visio` + `StoreVisioConferenceRequest` (groupe limité aux classes du cours de l'URL → erreur `groupe_id`, plus d'`abort` 422).
- Visio depuis la page de gestion : `POST /enseignant/visios` (`enseignant.visios.store`, `storeGestion`) + `StoreVisioConferenceGestionRequest`
  (`cours_id` requis et appartenant à l'enseignant, `groupe_id` limité aux classes du cours choisi).
- Création commune : `App\Actions\PlanifierVisioConference`. Le dialogue poste vers l'une ou l'autre route selon `coursId`.
- Tests : `VisioConferenceTest` (cas URL), `VisiosEnseignantTest` (cas gestion).
- À faire pour les mini-tâches 8 et 9 : même séparation des deux cas quand une clé étrangère est choisie dans le formulaire.

**8. Groupes de projets** ✅ (dialogue complet)
- `components/classes/ChampsCompositionGroupe.vue` : champs Membres / Thématiques / Témoin extraits de `Groupes/Create.vue` (qui l'utilise).
- `components/classes/DialogueCreationGroupe.vue` : selects Cours → Classe, puis la composition ; bouton « Nouveau groupe » sur `Enseignant/Groupes/Index.vue`.
- Props de la page : `cours` (`OptionsCoursEnseignant::ObtenirCoursAvecEtudiantsDisponiblesParEnseignant`), `thematiques`, `temoins`.
- Cas URL inchangé : `POST /cours/{cours}/classes/{classe}/groupes` + `StoreGroupeRequest` (règle témoin extraite dans `App\Rules\TemoinPartageUneThematique`).
- Cas gestion : `POST /enseignant/groupes` (`enseignant.groupes.store`, `GroupeController::storeGestion`) + `StoreGroupeGestionRequest` :
  `classe_id` d'un cours de l'enseignant, membres inscrits dans la classe et sans groupe, thématiques visibles, témoin actif et compatible.
- Tests : `GroupesEnseignantTest`.

**9. Suivi des travaux → « Nouveau projet »**
- `Enseignant/Projets/Index.vue` : bouton « Nouveau projet » → dialogue de choix du cours
  → `types-projets.create` (page existante).
- Note dans le sous-titre ou l'état vide : un projet apparaît ici dès qu'un groupe y travaille.

### Clôture
- `./vendor/bin/pint`, `php artisan wayfinder:generate --no-interaction`,
  `php artisan test --compact` (DB `testing_decoupage` si session parallèle).
