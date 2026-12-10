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

test("la création d'une classe depuis la page Classes ramène à cette page", function () {
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $cours = Cours::create(['nom_cours' => 'Histoire', 'code' => '330-H', 'groupe' => '01', 'enseignant_id' => $enseignant->id]);

    $this->actingAs($enseignant)
        ->from(route('enseignant.classes.index'))
        ->post(route('classes.store', $cours), ['numero' => '10001'])
        ->assertRedirect(route('enseignant.classes.index'));

    expect(Classe::where('cours_id', $cours->id)->where('numero', '10001')->exists())->toBeTrue();
});

test('la page Classes renvoie les étudiants vers leur tableau de bord', function () {
    $this->actingAs(User::factory()->create(['role' => 'etudiant']))
        ->get(route('enseignant.classes.index'))
        ->assertRedirect(route('dashboard'));
});
