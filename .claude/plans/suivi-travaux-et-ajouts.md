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

**4. Thématiques**
- Bouton « Ajouter » dans `pages/Enseignant/Thematiques/Index.vue` → `enseignant.thematiques.create` (Wayfinder).
- Aucun changement backend.

**5. Prop partagée : cours de l'enseignant**
- Réutiliser `ListeCoursEnseignant::pour()` (ou une variante légère id/code/groupe/nom_cours)
  pour fournir `cours` aux pages Classes, Groupes, Suivi des travaux, Visioconférences.
- Une mini-tâche par contrôleur si le diff grossit ; tests Pest : la prop contient seulement les cours de l'enseignant.

**6. Classes**
- Extraire le dialogue de création de classe de `pages/Cours/Show.vue` (≈ lignes 180-240)
  en composant `components/classes/DialogueCreationClasse.vue` avec un prop `coursId`.
- `Cours/Show.vue` l'utilise (comportement identique).
- `Enseignant/Classes/Index.vue` : bouton « Ajouter » → dialogue avec select du cours en plus.
- Test Pest : `POST /cours/{cours}/classes` depuis la page redirige bien (comportement existant).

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
