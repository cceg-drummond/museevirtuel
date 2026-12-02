<?php

use App\Models\Classe;
use App\Models\Cours;
use App\Models\EcheancierEtape;
use App\Models\EcheancierEtudiantProgress;
use App\Models\Groupe;
use App\Models\ProjetRecherche;
use App\Models\TypeProjet;
use App\Models\User;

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
