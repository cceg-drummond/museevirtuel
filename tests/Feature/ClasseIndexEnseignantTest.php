<?php

use App\Models\Classe;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\User;

test("la page Classes liste les classes de tous les cours de l'enseignant, triées par cours", function () {
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $histoire = Cours::create(['nom_cours' => 'Histoire', 'code' => '330-H', 'groupe' => '01', 'enseignant_id' => $enseignant->id]);
    $arts = Cours::create(['nom_cours' => 'Arts', 'code' => '510-A', 'groupe' => '02', 'enseignant_id' => $enseignant->id]);

    $classeHistoire = Classe::create(['cours_id' => $histoire->id, 'jour_semaine' => 'Lundi']);
    $etudiants = User::factory()->count(2)->create(['role' => 'etudiant']);
    $classeHistoire->etudiants()->attach($etudiants->pluck('id'));
    Groupe::create(['classe_id' => $classeHistoire->id, 'created_by' => $etudiants[0]->id]);
    $classeArts = Classe::create(['cours_id' => $arts->id]);

    // La classe d'un autre enseignant ne doit pas apparaître
    Classe::create(['cours_id' => Cours::create(['nom_cours' => 'Autre', 'code' => '999', 'groupe' => '01', 'enseignant_id' => User::factory()->create(['role' => 'enseignant'])->id])->id]);

    $this->actingAs($enseignant)
        ->get(route('enseignant.classes.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Enseignant/Classes/Index')
            ->has('classes', 2)
            ->where('classes.0.id', $classeArts->id)
            ->where('classes.1.id', $classeHistoire->id)
            ->where('classes.1.cours.code', '330-H')
            ->where('classes.1.jour_semaine', 'Lundi')
            ->where('classes.1.etudiants_count', 2)
            ->where('classes.1.groupes_count', 1)
        );
});

test("la page Classes fournit les cours de l'enseignant pour créer une classe", function () {
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $cours = Cours::create(['nom_cours' => 'Histoire', 'code' => '330-H', 'groupe' => '01', 'enseignant_id' => $enseignant->id]);
    Cours::create(['nom_cours' => 'Autre', 'code' => '999', 'groupe' => '01', 'enseignant_id' => User::factory()->create(['role' => 'enseignant'])->id]);

    $this->actingAs($enseignant)
        ->get(route('enseignant.classes.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('cours', 1)
            ->where('cours.0.id', $cours->id)
            ->where('cours.0.code', '330-H')
        );
});

/**
 * Crée un enseignant avec un cours.
 *
 * @return array{enseignant: User, cours: Cours}
 */
function creerCoursPourGestionClasses(): array
{
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $cours = Cours::create(['nom_cours' => 'Histoire', 'code' => '330-H', 'groupe' => '01', 'enseignant_id' => $enseignant->id]);

    return compact('enseignant', 'cours');
}

test('la création depuis la page de gestion crée la classe dans le cours choisi et ramène à la page', function () {
    ['enseignant' => $enseignant, 'cours' => $cours] = creerCoursPourGestionClasses();

    $this->actingAs($enseignant)
        ->from(route('enseignant.classes.index'))
        ->post(route('enseignant.classes.store'), ['cours_id' => $cours->id, 'numero' => '10001', 'nom' => 'Matin'])
        ->assertRedirect(route('enseignant.classes.index'));

    $this->assertDatabaseHas('classes', ['cours_id' => $cours->id, 'numero' => '10001', 'nom' => 'Matin', 'code' => '330-H']);
});

test('la création depuis la page de gestion exige un cours existant', function (mixed $coursId) {
    ['enseignant' => $enseignant] = creerCoursPourGestionClasses();

    $this->actingAs($enseignant)
        ->post(route('enseignant.classes.store'), ['cours_id' => $coursId, 'numero' => '10001'])
        ->assertSessionHasErrors(['cours_id']);

    $this->assertDatabaseMissing('classes', ['numero' => '10001']);
})->with([
    'absent' => [null],
    'non entier' => ['abc'],
    'inexistant' => [999999],
]);

test("la création depuis la page de gestion refuse le cours d'un autre enseignant", function () {
    ['enseignant' => $enseignant] = creerCoursPourGestionClasses();
    ['cours' => $autreCours] = creerCoursPourGestionClasses();

    $this->actingAs($enseignant)
        ->post(route('enseignant.classes.store'), ['cours_id' => $autreCours->id, 'numero' => '10001'])
        ->assertSessionHasErrors(['cours_id']);

    $this->assertDatabaseMissing('classes', ['cours_id' => $autreCours->id]);
});

test('la création depuis la page de gestion refuse un numéro déjà utilisé dans le cours choisi seulement', function () {
    ['enseignant' => $enseignant, 'cours' => $cours] = creerCoursPourGestionClasses();
    $autreCours = Cours::create(['nom_cours' => 'Arts', 'code' => '510-A', 'groupe' => '02', 'enseignant_id' => $enseignant->id]);
    Classe::create(['cours_id' => $cours->id, 'numero' => '10001']);

    $this->actingAs($enseignant)
        ->post(route('enseignant.classes.store'), ['cours_id' => $cours->id, 'numero' => '10001'])
        ->assertSessionHasErrors(['numero']);

    // Le même numéro reste permis dans un autre cours
    $this->actingAs($enseignant)
        ->post(route('enseignant.classes.store'), ['cours_id' => $autreCours->id, 'numero' => '10001'])
        ->assertSessionHasNoErrors();

    expect(Classe::where('numero', '10001')->count())->toBe(2);
});

test('la création depuis la page de gestion est réservée aux enseignants', function () {
    ['cours' => $cours] = creerCoursPourGestionClasses();

    $this->actingAs(User::factory()->create(['role' => 'etudiant']))
        ->post(route('enseignant.classes.store'), ['cours_id' => $cours->id, 'numero' => '10001'])
        ->assertRedirect(route('dashboard'));

    $this->assertDatabaseMissing('classes', ['numero' => '10001']);
});

test('la page Classes renvoie les étudiants vers leur tableau de bord', function () {
    $this->actingAs(User::factory()->create(['role' => 'etudiant']))
        ->get(route('enseignant.classes.index'))
        ->assertRedirect(route('dashboard'));
});
