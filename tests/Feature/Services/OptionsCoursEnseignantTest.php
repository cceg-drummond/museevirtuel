<?php

use App\Models\Classe;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\User;
use App\Services\OptionsCoursEnseignant;

test("retourne seulement les cours de l'enseignant, triés par nom, avec leurs classes", function () {
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $histoire = Cours::create(['nom_cours' => 'Histoire', 'code' => '330-H', 'groupe' => '01', 'enseignant_id' => $enseignant->id]);
    $arts = Cours::create(['nom_cours' => 'Arts', 'code' => '510-A', 'groupe' => '02', 'enseignant_id' => $enseignant->id]);
    $classeB = Classe::create(['cours_id' => $histoire->id, 'numero' => '00002', 'nom' => 'Soir']);
    $classeA = Classe::create(['cours_id' => $histoire->id, 'numero' => '00001', 'nom' => 'Jour']);

    // Le cours d'un autre enseignant ne doit pas apparaître
    Cours::create(['nom_cours' => 'Autre', 'code' => '999', 'groupe' => '01', 'enseignant_id' => User::factory()->create(['role' => 'enseignant'])->id]);

    $options = app(OptionsCoursEnseignant::class)->ObtenirCoursParEnseignant($enseignant);

    expect($options)->toHaveCount(2)
        ->and($options[0])->toMatchArray(['id' => $arts->id, 'nom_cours' => 'Arts', 'code' => '510-A', 'groupe' => '02'])
        ->and($options[0]['classes'])->toBeEmpty()
        ->and($options[1]['id'])->toBe($histoire->id)
        ->and($options[1]['classes']->all())->toBe([
            ['id' => $classeA->id, 'numero' => '00001', 'nom' => 'Jour'],
            ['id' => $classeB->id, 'numero' => '00002', 'nom' => 'Soir'],
        ]);
});

test('retourne les groupes de chaque classe, numérotés dans leur classe', function () {
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $etudiant = User::factory()->create(['role' => 'etudiant']);
    $cours = Cours::create(['nom_cours' => 'Histoire', 'code' => '330-H', 'groupe' => '01', 'enseignant_id' => $enseignant->id]);
    $classeA = Classe::create(['cours_id' => $cours->id, 'numero' => '00001']);
    $classeB = Classe::create(['cours_id' => $cours->id, 'numero' => '00002']);
    $groupeA1 = Groupe::create(['classe_id' => $classeA->id, 'created_by' => $etudiant->id]);
    $groupeB1 = Groupe::create(['classe_id' => $classeB->id, 'created_by' => $etudiant->id]);
    $groupeA2 = Groupe::create(['classe_id' => $classeA->id, 'created_by' => $etudiant->id]);

    $options = app(OptionsCoursEnseignant::class)->ObtenirCoursAvecGroupesParEnseignant($enseignant);

    expect($options)->toHaveCount(1)
        ->and($options[0]['classes'][0]['groupes']->all())->toBe([
            ['id' => $groupeA1->id, 'numero' => 1],
            ['id' => $groupeA2->id, 'numero' => 2],
        ])
        ->and($options[0]['classes'][1]['groupes']->all())->toBe([
            ['id' => $groupeB1->id, 'numero' => 1],
        ]);
});
