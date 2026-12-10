<?php

use App\Models\Classe;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Thematique;
use App\Models\User;
use Illuminate\Support\Collection;

test("la page Groupes liste les groupes de l'enseignant avec leur numéro, leurs membres et leur aîné", function () {
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $cours = Cours::create(['nom_cours' => 'Histoire', 'code' => '330-H', 'groupe' => '01', 'enseignant_id' => $enseignant->id]);
    $classe = Classe::create(['cours_id' => $cours->id]);
    $etudiants = User::factory()->count(2)->create(['role' => 'etudiant']);
    $temoin = User::factory()->create(['role' => 'personne_agee', 'statut' => 'actif']);

    $premier = Groupe::create(['classe_id' => $classe->id, 'created_by' => $etudiants[0]->id]);
    $premier->membres()->attach($etudiants->pluck('id'));
    $second = Groupe::create(['classe_id' => $classe->id, 'created_by' => $etudiants[1]->id, 'personne_agee_id' => $temoin->id]);

    // Le groupe d'un autre enseignant ne doit pas apparaître
    $autreCours = Cours::create(['nom_cours' => 'Autre', 'code' => '999', 'groupe' => '01', 'enseignant_id' => User::factory()->create(['role' => 'enseignant'])->id]);
    Groupe::create(['classe_id' => Classe::create(['cours_id' => $autreCours->id])->id, 'created_by' => $etudiants[0]->id]);

    $this->actingAs($enseignant)
        ->get(route('enseignant.groupes.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Enseignant/Groupes/Index')
            ->has('groupes', 2)
            ->where('groupes.0.id', $premier->id)
            ->where('groupes.0.numero', $premier->numero)
            ->where('groupes.0.membres_count', 2)
            ->where('groupes.0.temoin', null)
            ->where('groupes.1.numero', $second->numero)
            ->where('groupes.1.temoin.id', $temoin->id)
            ->where('groupes.1.cours.code', '330-H')
        );
});

test('la page Groupes renvoie les étudiants vers leur tableau de bord', function () {
    $this->actingAs(User::factory()->create(['role' => 'etudiant']))
        ->get(route('enseignant.groupes.index'))
        ->assertRedirect(route('dashboard'));
});

// ─── Création depuis la page de gestion ───────────────────────────────────────

/**
 * Crée un enseignant avec un cours, une classe, deux étudiants inscrits sans groupe, une thématique et un témoin compatible.
 *
 * @return array{enseignant: User, cours: Cours, classe: Classe, etudiants: Collection<int, User>, thematique: Thematique, temoin: User}
 */
function creerScenarioGestionGroupes(): array
{
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $cours = Cours::create(['nom_cours' => 'Histoire', 'code' => '330-H', 'groupe' => '01', 'enseignant_id' => $enseignant->id]);
    $classe = Classe::create(['cours_id' => $cours->id, 'numero' => '10001']);
    $etudiants = User::factory()->count(2)->create(['role' => 'etudiant']);
    $classe->etudiants()->attach($etudiants->pluck('id'));
    $thematique = Thematique::factory()->create(['enseignant_id' => $enseignant->id]);
    $temoin = User::factory()->create(['role' => 'personne_agee', 'statut' => 'actif']);
    $temoin->thematiquesChoisies()->attach($thematique->id);

    return compact('enseignant', 'cours', 'classe', 'etudiants', 'thematique', 'temoin');
}

test('la page Groupes fournit les classes avec leurs étudiants sans groupe, les thématiques et les témoins', function () {
    $s = creerScenarioGestionGroupes();
    $groupe = Groupe::create(['classe_id' => $s['classe']->id, 'created_by' => $s['enseignant']->id]);
    $groupe->membres()->attach($s['etudiants'][0]->id);

    $this->actingAs($s['enseignant'])
        ->get(route('enseignant.groupes.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('cours', 1)
            ->where('cours.0.classes.0.id', $s['classe']->id)
            ->has('cours.0.classes.0.etudiants', 1)
            ->where('cours.0.classes.0.etudiants.0.id', $s['etudiants'][1]->id)
            ->where('thematiques.0.id', $s['thematique']->id)
            ->where('temoins.0.id', $s['temoin']->id)
        );
});

test('la création depuis la page de gestion crée le groupe dans la classe choisie et ramène à la page', function () {
    $s = creerScenarioGestionGroupes();

    $this->actingAs($s['enseignant'])
        ->from(route('enseignant.groupes.index'))
        ->post(route('enseignant.groupes.store'), [
            'classe_id' => $s['classe']->id,
            'membres' => $s['etudiants']->pluck('id')->all(),
            'thematiques' => [$s['thematique']->id],
            'personne_agee_id' => $s['temoin']->id,
        ])
        ->assertRedirect(route('enseignant.groupes.index'));

    $groupe = Groupe::where('classe_id', $s['classe']->id)->firstOrFail();

    expect($groupe->created_by)->toBe($s['enseignant']->id)
        ->and($groupe->personne_agee_id)->toBe($s['temoin']->id)
        ->and($groupe->membres()->pluck('users.id')->sort()->values()->all())->toBe($s['etudiants']->pluck('id')->sort()->values()->all())
        ->and($groupe->thematiques()->pluck('thematiques.id')->all())->toBe([$s['thematique']->id]);
});

test('la création depuis la page de gestion exige une classe existante', function (mixed $classeId) {
    $s = creerScenarioGestionGroupes();

    $this->actingAs($s['enseignant'])
        ->post(route('enseignant.groupes.store'), [
            'classe_id' => $classeId,
            'membres' => [$s['etudiants'][0]->id],
            'thematiques' => [$s['thematique']->id],
        ])
        ->assertSessionHasErrors(['classe_id']);

    expect(Groupe::count())->toBe(0);
})->with([
    'absente' => [null],
    'non entière' => ['abc'],
    'inexistante' => [999999],
]);

test("la création depuis la page de gestion refuse la classe d'un autre enseignant", function () {
    $s = creerScenarioGestionGroupes();
    $autre = creerScenarioGestionGroupes();

    $this->actingAs($s['enseignant'])
        ->post(route('enseignant.groupes.store'), [
            'classe_id' => $autre['classe']->id,
            'membres' => [$autre['etudiants'][0]->id],
            'thematiques' => [$s['thematique']->id],
        ])
        ->assertSessionHasErrors(['classe_id']);

    expect(Groupe::count())->toBe(0);
});

test('la création depuis la page de gestion refuse un membre hors de la classe ou déjà dans un groupe', function () {
    $s = creerScenarioGestionGroupes();
    $horsClasse = User::factory()->create(['role' => 'etudiant']);
    $groupeExistant = Groupe::create(['classe_id' => $s['classe']->id, 'created_by' => $s['enseignant']->id]);
    $groupeExistant->membres()->attach($s['etudiants'][0]->id);

    foreach ([$horsClasse->id, $s['etudiants'][0]->id, 999999] as $membreId) {
        $this->actingAs($s['enseignant'])
            ->post(route('enseignant.groupes.store'), [
                'classe_id' => $s['classe']->id,
                'membres' => [$membreId],
                'thematiques' => [$s['thematique']->id],
            ])
            ->assertSessionHasErrors(['membres.0']);
    }

    $this->actingAs($s['enseignant'])
        ->post(route('enseignant.groupes.store'), [
            'classe_id' => $s['classe']->id,
            'membres' => [],
            'thematiques' => [$s['thematique']->id],
        ])
        ->assertSessionHasErrors(['membres']);

    expect(Groupe::count())->toBe(1);
});

test("la création depuis la page de gestion refuse une thématique qui n'est pas visible par l'enseignant", function () {
    $s = creerScenarioGestionGroupes();
    $thematiqueAutre = Thematique::factory()->create(['enseignant_id' => User::factory()->create(['role' => 'enseignant'])->id]);

    $this->actingAs($s['enseignant'])
        ->post(route('enseignant.groupes.store'), [
            'classe_id' => $s['classe']->id,
            'membres' => [$s['etudiants'][0]->id],
            'thematiques' => [$thematiqueAutre->id],
        ])
        ->assertSessionHasErrors(['thematiques.0']);

    expect(Groupe::count())->toBe(0);
});

test('la création depuis la page de gestion refuse un témoin inactif ou sans thématique commune', function () {
    $s = creerScenarioGestionGroupes();
    $inactif = User::factory()->create(['role' => 'personne_agee', 'statut' => 'en_attente']);
    $inactif->thematiquesChoisies()->attach($s['thematique']->id);
    $sansThematiqueCommune = User::factory()->create(['role' => 'personne_agee', 'statut' => 'actif']);

    foreach ([$inactif->id, $sansThematiqueCommune->id] as $temoinId) {
        $this->actingAs($s['enseignant'])
            ->post(route('enseignant.groupes.store'), [
                'classe_id' => $s['classe']->id,
                'membres' => [$s['etudiants'][0]->id],
                'thematiques' => [$s['thematique']->id],
                'personne_agee_id' => $temoinId,
            ])
            ->assertSessionHasErrors(['personne_agee_id']);
    }

    expect(Groupe::count())->toBe(0);
});

test('la création depuis la page de gestion est réservée aux enseignants', function () {
    $s = creerScenarioGestionGroupes();

    $this->actingAs($s['etudiants'][0])
        ->post(route('enseignant.groupes.store'), [
            'classe_id' => $s['classe']->id,
            'membres' => [$s['etudiants'][0]->id],
            'thematiques' => [$s['thematique']->id],
        ])
        ->assertRedirect(route('dashboard'));

    expect(Groupe::count())->toBe(0);
});
