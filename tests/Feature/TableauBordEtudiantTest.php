<?php

use App\Models\Classe;
use App\Models\Cours;
use App\Models\EcheancierEtape;
use App\Models\EcheancierEtudiantProgress;
use App\Models\Groupe;
use App\Models\GroupeTache;
use App\Models\ProjetRecherche;
use App\Models\ProjetVoteRemise;
use App\Models\TypeProjet;
use App\Models\TypeProjetTache;
use App\Models\User;
use App\Models\VisioConference;

/**
 * Crée un étudiant inscrit dans un cours, membre d'un groupe jumelé à un témoin.
 *
 * @return array{etudiant: User, enseignant: User, cours: Cours, classe: Classe, groupe: Groupe, temoin: User}
 */
function creerTableauBordEtudiant(): array
{
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $etudiant = User::factory()->create(['role' => 'etudiant']);
    $temoin = User::factory()->create(['role' => 'personne_agee']);

    $cours = Cours::create(['nom_cours' => 'Histoire', 'code' => '330-TB', 'groupe' => '01', 'enseignant_id' => $enseignant->id]);
    $classe = Classe::create(['cours_id' => $cours->id]);
    $classe->etudiants()->attach($etudiant->id);

    $groupe = Groupe::create(['classe_id' => $classe->id, 'created_by' => $etudiant->id, 'personne_agee_id' => $temoin->id]);
    $groupe->membres()->attach($etudiant->id);

    return compact('etudiant', 'enseignant', 'cours', 'classe', 'groupe', 'temoin');
}

/**
 * Crée un projet du groupe pour un nouveau type de projet du cours.
 *
 * @param  array<string, mixed>  $typeProjet
 * @param  array<string, mixed>  $projet
 */
function creerProjetEtudiant(Groupe $groupe, User $enseignant, array $typeProjet = [], array $projet = []): ProjetRecherche
{
    $type = TypeProjet::create([
        'enseignant_id' => $enseignant->id,
        'cours_id' => $groupe->classe->cours_id,
        'nom' => uniqid('TP '),
        'accessible' => true,
        ...$typeProjet,
    ]);

    return ProjetRecherche::create(['groupe_id' => $groupe->id, 'type_projet_id' => $type->id, ...$projet]);
}

test("la prochaine étape est le projet non remis le plus proche de sa date de remise, avec l'étape non cochée suivante", function () {
    ['etudiant' => $etudiant, 'enseignant' => $enseignant, 'cours' => $cours, 'classe' => $classe, 'groupe' => $groupe, 'temoin' => $temoin] = creerTableauBordEtudiant();

    creerProjetEtudiant($groupe, $enseignant, ['date_remise' => now()->addWeeks(3)]);
    creerProjetEtudiant($groupe, $enseignant);
    $urgent = creerProjetEtudiant($groupe, $enseignant, ['date_remise' => now()->addWeek()], ['titre_projet' => 'Les filatures']);

    $faite = EcheancierEtape::create(['cours_id' => $cours->id, 'semaine' => 1, 'etape' => 'Choisir le sujet', 'ordre' => 1]);
    EcheancierEtudiantProgress::create(['echeancier_etape_id' => $faite->id, 'user_id' => $etudiant->id, 'is_done' => true]);
    EcheancierEtape::create(['cours_id' => $cours->id, 'semaine' => 3, 'etape' => 'Rédaction', 'ordre' => 1]);
    EcheancierEtape::create(['cours_id' => $cours->id, 'semaine' => 2, 'etape' => 'Entrevue', 'ordre' => 2]);

    $this->actingAs($etudiant)
        ->get('/cours')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Cours/Index')
            ->where('prochaineEtape.titre', 'Les filatures')
            ->where('prochaineEtape.type_projet', $urgent->typeProjet->only('id', 'nom'))
            ->where('prochaineEtape.date_remise', $urgent->typeProjet->date_remise->toIso8601String())
            ->where('prochaineEtape.statut', 'en_cours')
            ->where('prochaineEtape.cours', $cours->only('id', 'code', 'nom_cours'))
            ->where('prochaineEtape.classe_id', $classe->id)
            ->where('prochaineEtape.groupe_id', $groupe->id)
            ->where('prochaineEtape.temoin', $temoin->only('prenom', 'nom'))
            ->where('prochaineEtape.etape', ['semaine' => 2, 'etape' => 'Entrevue'])
        );
});

test('une étape cochée par un autre étudiant reste à faire et un projet en retard passe en premier', function () {
    ['etudiant' => $etudiant, 'enseignant' => $enseignant, 'cours' => $cours, 'groupe' => $groupe] = creerTableauBordEtudiant();
    $groupe->update(['personne_agee_id' => null]);

    creerProjetEtudiant($groupe, $enseignant, ['date_remise' => now()->addDay()]);
    $enRetard = creerProjetEtudiant($groupe, $enseignant, ['date_remise' => now()->subDay()]);

    $etape = EcheancierEtape::create(['cours_id' => $cours->id, 'semaine' => 1, 'etape' => 'Choisir le sujet', 'ordre' => 1]);
    EcheancierEtudiantProgress::create(['echeancier_etape_id' => $etape->id, 'user_id' => User::factory()->create(['role' => 'etudiant'])->id, 'is_done' => true]);

    $this->actingAs($etudiant)
        ->get('/cours')
        ->assertInertia(fn ($page) => $page
            ->where('prochaineEtape.type_projet.id', $enRetard->type_projet_id)
            ->where('prochaineEtape.statut', 'en_retard')
            ->where('prochaineEtape.temoin', null)
            ->where('prochaineEtape.etape.etape', 'Choisir le sujet')
        );
});

test("il n'y a pas de prochaine étape quand les projets sont remis, inaccessibles ou dans un cours verrouillé", function () {
    ['etudiant' => $etudiant, 'enseignant' => $enseignant, 'groupe' => $groupe] = creerTableauBordEtudiant();

    creerProjetEtudiant($groupe, $enseignant, [], ['remis_le' => now()->subDay()]);
    creerProjetEtudiant($groupe, $enseignant, ['accessible' => false]);

    $verrouille = creerTableauBordEtudiant();
    $verrouille['classe']->etudiants()->attach($etudiant->id);
    $verrouille['groupe']->membres()->attach($etudiant->id);
    $verrouille['cours']->update(['is_verrouille' => true]);
    creerProjetEtudiant($verrouille['groupe'], $verrouille['enseignant']);

    $this->actingAs($etudiant)
        ->get('/cours')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('prochaineEtape', null));
});

test('un type de projet rendu accessible à la classe seulement compte pour la prochaine étape', function () {
    ['etudiant' => $etudiant, 'enseignant' => $enseignant, 'classe' => $classe, 'groupe' => $groupe] = creerTableauBordEtudiant();

    $projet = creerProjetEtudiant($groupe, $enseignant, ['accessible' => false]);
    $projet->typeProjet->classes()->attach($classe->id);

    $this->actingAs($etudiant)
        ->get('/cours')
        ->assertInertia(fn ($page) => $page->where('prochaineEtape.type_projet.id', $projet->type_projet_id));
});

test('la liste à faire présente les retards, les votes attendus, les tâches assignées puis trois étapes par cours', function () {
    ['etudiant' => $etudiant, 'enseignant' => $enseignant, 'cours' => $cours, 'classe' => $classe, 'groupe' => $groupe] = creerTableauBordEtudiant();
    $coequipier = User::factory()->create(['role' => 'etudiant']);
    $groupe->membres()->attach($coequipier->id);

    $enRetard = creerProjetEtudiant($groupe, $enseignant, ['date_remise' => now()->subDays(2)], ['titre_projet' => 'Les filatures']);
    $aVoter = creerProjetEtudiant($groupe, $enseignant, ['date_remise' => now()->addWeek()]);
    ProjetVoteRemise::create(['projet_id' => $aVoter->id, 'user_id' => $coequipier->id, 'vote' => true]);

    $tache = TypeProjetTache::create(['type_projet_id' => $aVoter->type_projet_id, 'titre' => 'Dessiner le schéma', 'ordre' => 1]);
    $assignee = GroupeTache::create(['tache_id' => $tache->id, 'groupe_id' => $groupe->id, 'assigne_a' => $etudiant->id]);
    $terminee = TypeProjetTache::create(['type_projet_id' => $aVoter->type_projet_id, 'titre' => 'Lire la fiche', 'ordre' => 2]);
    GroupeTache::create(['tache_id' => $terminee->id, 'groupe_id' => $groupe->id, 'assigne_a' => $etudiant->id, 'completed_at' => now()]);
    $autreMembre = TypeProjetTache::create(['type_projet_id' => $aVoter->type_projet_id, 'titre' => 'Écrire la conclusion', 'ordre' => 3]);
    GroupeTache::create(['tache_id' => $autreMembre->id, 'groupe_id' => $groupe->id, 'assigne_a' => $coequipier->id]);

    $cochee = EcheancierEtape::create(['cours_id' => $cours->id, 'semaine' => 1, 'etape' => 'Choisir le sujet', 'ordre' => 1]);
    EcheancierEtudiantProgress::create(['echeancier_etape_id' => $cochee->id, 'user_id' => $etudiant->id, 'is_done' => true]);
    foreach ([[2, 'Recherche'], [3, 'Entrevue'], [4, 'Rédaction'], [5, 'Remise']] as [$semaine, $nom]) {
        EcheancierEtape::create(['cours_id' => $cours->id, 'semaine' => $semaine, 'etape' => $nom, 'ordre' => 1]);
    }
    $premiere = EcheancierEtape::where('etape', 'Recherche')->first();

    $this->actingAs($etudiant)
        ->get('/cours')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('aFaire', 6)
            ->where('aFaire.0', [
                'type' => 'retard',
                'cle' => "retard-{$enRetard->id}",
                'cours' => $cours->only('id', 'code'),
                'classe_id' => $classe->id,
                'groupe_id' => $groupe->id,
                'type_projet_id' => $enRetard->type_projet_id,
                'projet' => 'Les filatures',
                'date' => $enRetard->typeProjet->date_remise->toIso8601String(),
            ])
            ->where('aFaire.1.type', 'vote')
            ->where('aFaire.1.projet', $aVoter->typeProjet->nom)
            ->where('aFaire.1.votes_pour', 1)
            ->where('aFaire.1.membres', 2)
            ->where('aFaire.2.type', 'tache')
            ->where('aFaire.2.cle', "tache-{$assignee->id}")
            ->where('aFaire.2.titre', 'Dessiner le schéma')
            ->where('aFaire.3', [
                'type' => 'etape',
                'cle' => "etape-{$premiere->id}",
                'cours' => $cours->only('id', 'code'),
                'etape_id' => $premiere->id,
                'semaine' => 2,
                'titre' => 'Recherche',
            ])
            ->where('aFaire.4.titre', 'Entrevue')
            ->where('aFaire.5.titre', 'Rédaction')
        );
});

test('la liste à faire ignore les votes déjà donnés, les votes contre et les projets remis', function () {
    ['etudiant' => $etudiant, 'enseignant' => $enseignant, 'groupe' => $groupe] = creerTableauBordEtudiant();
    $coequipier = User::factory()->create(['role' => 'etudiant']);
    $groupe->membres()->attach($coequipier->id);

    $dejaVote = creerProjetEtudiant($groupe, $enseignant);
    ProjetVoteRemise::create(['projet_id' => $dejaVote->id, 'user_id' => $coequipier->id, 'vote' => true]);
    ProjetVoteRemise::create(['projet_id' => $dejaVote->id, 'user_id' => $etudiant->id, 'vote' => true]);

    $voteContre = creerProjetEtudiant($groupe, $enseignant);
    ProjetVoteRemise::create(['projet_id' => $voteContre->id, 'user_id' => $coequipier->id, 'vote' => false]);

    $remis = creerProjetEtudiant($groupe, $enseignant, ['date_remise' => now()->subWeek()], ['remis_le' => now()->subDay()]);
    ProjetVoteRemise::create(['projet_id' => $remis->id, 'user_id' => $coequipier->id, 'vote' => true]);
    $tache = TypeProjetTache::create(['type_projet_id' => $remis->type_projet_id, 'titre' => 'Relire', 'ordre' => 1]);
    GroupeTache::create(['tache_id' => $tache->id, 'groupe_id' => $groupe->id, 'assigne_a' => $etudiant->id]);

    $this->actingAs($etudiant)
        ->get('/cours')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('aFaire', []));
});

test("les prochaines visios de l'étudiant sont celles du cours ou de son groupe, avec le code du cours et le numéro du groupe", function () {
    ['etudiant' => $etudiant, 'enseignant' => $enseignant, 'cours' => $cours, 'classe' => $classe, 'groupe' => $groupe] = creerTableauBordEtudiant();
    $autreGroupe = Groupe::create(['classe_id' => $classe->id, 'created_by' => $enseignant->id]);
    $visio = fn (string $titre, $quand, ?int $groupeId = null) => VisioConference::create([
        'cours_id' => $cours->id, 'groupe_id' => $groupeId, 'animateur_id' => $enseignant->id,
        'jitsi_room' => uniqid('salle-'), 'titre' => $titre, 'scheduled_at' => $quand,
    ]);

    $visio('Tout le cours', now()->addDays(2));
    $visio('Mon groupe', now()->addDay(), $groupe->id);
    $visio('Autre groupe', now()->addDay(), $autreGroupe->id);
    $visio('Passée', now()->subDay());

    $this->actingAs($etudiant)
        ->get('/cours')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('prochainesVisios', 2)
            ->where('prochainesVisios.0.titre', 'Mon groupe')
            ->where('prochainesVisios.0.cours', $cours->only('id', 'nom_cours', 'code', 'groupe'))
            ->where('prochainesVisios.0.groupe_numero', 1)
            ->where('prochainesVisios.1.titre', 'Tout le cours')
            ->where('prochainesVisios.1.groupe_numero', null)
        );
});
