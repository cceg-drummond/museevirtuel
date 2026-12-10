<?php

use App\Models\Classe;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\User;
use App\Models\VisioConference;

test("la page Visioconférences liste les visios de tous les cours de l'enseignant, la plus récente d'abord", function () {
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $cours = Cours::create(['nom_cours' => 'Histoire', 'code' => '330-H', 'groupe' => '01', 'enseignant_id' => $enseignant->id]);

    $passee = VisioConference::create(['cours_id' => $cours->id, 'animateur_id' => $enseignant->id, 'jitsi_room' => 'a', 'titre' => 'Passée', 'scheduled_at' => now()->subWeek(), 'ended_at' => now()->subWeek()]);
    $aVenir = VisioConference::create(['cours_id' => $cours->id, 'animateur_id' => $enseignant->id, 'jitsi_room' => 'b', 'titre' => 'À venir', 'scheduled_at' => now()->addDay()]);

    // La visio d'un autre enseignant ne doit pas apparaître
    $autre = User::factory()->create(['role' => 'enseignant']);
    $autreCours = Cours::create(['nom_cours' => 'Autre', 'code' => '999', 'groupe' => '01', 'enseignant_id' => $autre->id]);
    VisioConference::create(['cours_id' => $autreCours->id, 'animateur_id' => $autre->id, 'jitsi_room' => 'c', 'titre' => 'Autre', 'scheduled_at' => now()->addDay()]);

    $this->actingAs($enseignant)
        ->get(route('enseignant.visios.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Enseignant/Visios/Index')
            ->has('visios', 2)
            ->where('visios.0.id', $aVenir->id)
            ->where('visios.0.cours.code', '330-H')
            ->where('visios.0.animateur.id', $enseignant->id)
            ->where('visios.1.id', $passee->id)
            ->where('visios.1.has_recording', false)
        );
});

test("la page Visioconférences fournit les cours de l'enseignant avec leurs groupes pour planifier une visio", function () {
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $cours = Cours::create(['nom_cours' => 'Histoire', 'code' => '330-H', 'groupe' => '01', 'enseignant_id' => $enseignant->id]);
    $classe = Classe::create(['cours_id' => $cours->id, 'numero' => '10001']);
    $groupe = Groupe::create(['classe_id' => $classe->id, 'created_by' => User::factory()->create(['role' => 'etudiant'])->id]);
    Cours::create(['nom_cours' => 'Autre', 'code' => '999', 'groupe' => '01', 'enseignant_id' => User::factory()->create(['role' => 'enseignant'])->id]);

    $this->actingAs($enseignant)
        ->get(route('enseignant.visios.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('cours', 1)
            ->where('cours.0.id', $cours->id)
            ->where('cours.0.classes.0.id', $classe->id)
            ->where('cours.0.classes.0.groupes.0.id', $groupe->id)
            ->where('cours.0.classes.0.groupes.0.numero', 1)
        );
});

/**
 * Crée un enseignant avec un cours, une classe et un groupe.
 *
 * @return array{enseignant: User, cours: Cours, groupe: Groupe}
 */
function creerCoursAvecGroupePourGestion(): array
{
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $cours = Cours::create(['nom_cours' => 'Histoire', 'code' => '330-H', 'groupe' => '01', 'enseignant_id' => $enseignant->id]);
    $groupe = Groupe::create(['classe_id' => Classe::create(['cours_id' => $cours->id])->id, 'created_by' => User::factory()->create(['role' => 'etudiant'])->id]);

    return compact('enseignant', 'cours', 'groupe');
}

test('la planification depuis la page de gestion crée la visio dans le cours choisi et ramène à la page', function () {
    ['enseignant' => $enseignant, 'cours' => $cours, 'groupe' => $groupe] = creerCoursAvecGroupePourGestion();

    $this->actingAs($enseignant)
        ->from(route('enseignant.visios.index'))
        ->post(route('enseignant.visios.store'), ['cours_id' => $cours->id, 'titre' => 'Lancement', 'groupe_id' => $groupe->id])
        ->assertRedirect(route('enseignant.visios.index'));

    $visio = VisioConference::where('titre', 'Lancement')->firstOrFail();

    expect($visio->cours_id)->toBe($cours->id)
        ->and($visio->groupe_id)->toBe($groupe->id)
        ->and($visio->animateur_id)->toBe($enseignant->id)
        ->and($visio->jitsi_room)->toMatch('/^\d{4}-[A-Za-z0-9]{8}$/');
});

test('la planification depuis la page de gestion accepte une visio ouverte à tous les groupes', function () {
    ['enseignant' => $enseignant, 'cours' => $cours] = creerCoursAvecGroupePourGestion();

    $this->actingAs($enseignant)
        ->post(route('enseignant.visios.store'), ['cours_id' => $cours->id, 'titre' => 'Commune', 'groupe_id' => null])
        ->assertSessionHasNoErrors();

    expect(VisioConference::where('titre', 'Commune')->value('groupe_id'))->toBeNull();
});

test('la planification depuis la page de gestion exige un cours existant', function (mixed $coursId) {
    ['enseignant' => $enseignant] = creerCoursAvecGroupePourGestion();

    $this->actingAs($enseignant)
        ->post(route('enseignant.visios.store'), ['cours_id' => $coursId, 'titre' => 'Sans cours'])
        ->assertSessionHasErrors(['cours_id']);

    expect(VisioConference::where('titre', 'Sans cours')->exists())->toBeFalse();
})->with([
    'absent' => [null],
    'non entier' => ['abc'],
    'inexistant' => [999999],
]);

test("la planification depuis la page de gestion refuse le cours d'un autre enseignant", function () {
    ['enseignant' => $enseignant] = creerCoursAvecGroupePourGestion();
    ['cours' => $autreCours] = creerCoursAvecGroupePourGestion();

    $this->actingAs($enseignant)
        ->post(route('enseignant.visios.store'), ['cours_id' => $autreCours->id, 'titre' => 'Intrusion'])
        ->assertSessionHasErrors(['cours_id']);

    expect(VisioConference::where('titre', 'Intrusion')->exists())->toBeFalse();
});

test("la planification depuis la page de gestion refuse un groupe qui n'est pas dans le cours choisi", function () {
    ['enseignant' => $enseignant, 'cours' => $cours] = creerCoursAvecGroupePourGestion();
    $coursSansCeGroupe = Cours::create(['nom_cours' => 'Arts', 'code' => '510-A', 'groupe' => '02', 'enseignant_id' => $enseignant->id]);
    ['groupe' => $groupeAutreEnseignant] = creerCoursAvecGroupePourGestion();
    $groupeDuCours = Groupe::where('classe_id', $cours->classes()->value('id'))->value('id');

    foreach ([
        [$coursSansCeGroupe->id, $groupeDuCours],
        [$cours->id, $groupeAutreEnseignant->id],
        [$cours->id, 999999],
    ] as [$coursId, $groupeId]) {
        $this->actingAs($enseignant)
            ->post(route('enseignant.visios.store'), ['cours_id' => $coursId, 'titre' => 'Mauvais groupe', 'groupe_id' => $groupeId])
            ->assertSessionHasErrors(['groupe_id']);
    }

    expect(VisioConference::where('titre', 'Mauvais groupe')->exists())->toBeFalse();
});

test('la planification depuis la page de gestion est réservée aux enseignants', function () {
    ['cours' => $cours] = creerCoursAvecGroupePourGestion();

    $this->actingAs(User::factory()->create(['role' => 'etudiant']))
        ->post(route('enseignant.visios.store'), ['cours_id' => $cours->id, 'titre' => 'Étudiant'])
        ->assertRedirect(route('dashboard'));

    expect(VisioConference::where('titre', 'Étudiant')->exists())->toBeFalse();
});

test('la page Visioconférences renvoie les étudiants vers leur tableau de bord', function () {
    $this->actingAs(User::factory()->create(['role' => 'etudiant']))
        ->get(route('enseignant.visios.index'))
        ->assertRedirect(route('dashboard'));
});
