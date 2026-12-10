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

**7. Visioconférences**
- Même approche : extraire le dialogue « Planifier une visioconférence » de `Cours/Show.vue`
  (≈ lignes 489-500 et 1083-1150) en `components/classes/DialogueCreationVisio.vue`.
- `Enseignant/Visios/Index.vue` : select du cours ; le select groupe dépend du cours choisi
  (prop groupes par cours, ou groupes inclus dans la prop cours).

**8. Groupes de projets**
- `Enseignant/Groupes/Index.vue` : bouton « Ajouter » → petit dialogue cours → classe
  → lien vers `GET /cours/{cours}/classes/{classe}/groupes/create` (page existante).
- Prop : cours avec leurs classes (id, numero, nom).

**9. Suivi des travaux → « Nouveau projet »**
- `Enseignant/Projets/Index.vue` : bouton « Nouveau projet » → dialogue de choix du cours
  → `types-projets.create` (page existante).
- Note dans le sous-titre ou l'état vide : un projet apparaît ici dès qu'un groupe y travaille.

### Clôture
- `./vendor/bin/pint`, `php artisan wayfinder:generate --no-interaction`,
  `php artisan test --compact` (DB `testing_decoupage` si session parallèle).
