<?php

use App\Models\Classe;
use App\Models\Cours;
use App\Models\EcheancierEtape;
use App\Models\EcheancierEtudiantProgress;
use App\Models\User;

/**
 * Inscrit l'étudiant dans un nouveau cours et retourne ce cours.
 */
function inscrireEtudiantEcheancier(User $etudiant, User $enseignant, string $nom): Cours
{
    $cours = Cours::create(['nom_cours' => $nom, 'code' => '330-EC', 'groupe' => '01', 'enseignant_id' => $enseignant->id]);
    Classe::create(['cours_id' => $cours->id])->etudiants()->attach($etudiant->id);

    return $cours;
}

test("la page Mon échéancier présente une carte par cours avec le nombre d'étapes cochées par l'étudiant", function () {
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $etudiant = User::factory()->create(['role' => 'etudiant']);
    $sociologie = inscrireEtudiantEcheancier($etudiant, $enseignant, 'Sociologie');
    $histoire = inscrireEtudiantEcheancier($etudiant, $enseignant, 'Histoire');
    inscrireEtudiantEcheancier($etudiant, $enseignant, 'Verrouillé')->update(['is_verrouille' => true]);

    $sujet = EcheancierEtape::create(['cours_id' => $histoire->id, 'semaine' => 1, 'etape' => 'Sujet', 'ordre' => 1]);
    $entrevue = EcheancierEtape::create(['cours_id' => $histoire->id, 'semaine' => 2, 'etape' => 'Entrevue', 'ordre' => 1]);
    EcheancierEtudiantProgress::create(['echeancier_etape_id' => $sujet->id, 'user_id' => $etudiant->id, 'is_done' => true]);
    // La progression d'un autre étudiant ne compte pas
    EcheancierEtudiantProgress::create(['echeancier_etape_id' => $entrevue->id, 'user_id' => User::factory()->create(['role' => 'etudiant'])->id, 'is_done' => true]);

    $this->actingAs($etudiant)
        ->get('/etudiant/echeancier')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Etudiant/Echeancier/Index')
            ->has('cours', 2)
            ->where('cours.0', [
                'id' => $histoire->id,
                'nom_cours' => 'Histoire',
                'code' => '330-EC',
                'groupe' => '01',
                'etapes_count' => 2,
                'etapes_faites_count' => 1,
            ])
            ->where('cours.1.id', $sociologie->id)
            ->where('cours.1.etapes_count', 0)
        );
});

test("l'échéancier d'un cours présente ses étapes dans l'ordre avec celles cochées par l'étudiant", function () {
    $etudiant = User::factory()->create(['role' => 'etudiant']);
    $cours = inscrireEtudiantEcheancier($etudiant, User::factory()->create(['role' => 'enseignant']), 'Histoire');

    $entrevue = EcheancierEtape::create(['cours_id' => $cours->id, 'semaine' => 2, 'etape' => 'Entrevue', 'ordre' => 1]);
    $sujet = EcheancierEtape::create(['cours_id' => $cours->id, 'semaine' => 1, 'etape' => 'Sujet', 'ordre' => 2, 'is_done' => true]);
    $equipes = EcheancierEtape::create(['cours_id' => $cours->id, 'semaine' => 1, 'etape' => 'Équipes', 'ordre' => 1]);
    EcheancierEtudiantProgress::create(['echeancier_etape_id' => $sujet->id, 'user_id' => $etudiant->id, 'is_done' => true]);

    $this->actingAs($etudiant)
        ->get("/etudiant/echeancier/{$cours->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Etudiant/Echeancier/Show')
            ->where('cours', $cours->only('id', 'nom_cours', 'code', 'groupe'))
            ->where('etapes', [
                ['id' => $equipes->id, 'semaine' => 1, 'etape' => 'Équipes', 'is_done' => false, 'ordre' => 1, 'etudiant_done' => false],
                ['id' => $sujet->id, 'semaine' => 1, 'etape' => 'Sujet', 'is_done' => true, 'ordre' => 2, 'etudiant_done' => true],
                ['id' => $entrevue->id, 'semaine' => 2, 'etape' => 'Entrevue', 'is_done' => false, 'ordre' => 1, 'etudiant_done' => false],
            ])
        );
});

test("cocher une étape depuis l'échéancier d'un cours y revient avec la progression à jour", function () {
    $etudiant = User::factory()->create(['role' => 'etudiant']);
    $cours = inscrireEtudiantEcheancier($etudiant, User::factory()->create(['role' => 'enseignant']), 'Histoire');
    $etape = EcheancierEtape::create(['cours_id' => $cours->id, 'semaine' => 1, 'etape' => 'Sujet', 'ordre' => 1]);

    $this->actingAs($etudiant)
        ->from("/etudiant/echeancier/{$cours->id}")
        ->patch("/cours/{$cours->id}/echeancier/{$etape->id}/toggle-etudiant")
        ->assertRedirect("/etudiant/echeancier/{$cours->id}");

    $this->actingAs($etudiant)
        ->get("/etudiant/echeancier/{$cours->id}")
        ->assertInertia(fn ($page) => $page->where('etapes.0.etudiant_done', true));
});

test("un étudiant ne peut pas consulter l'échéancier d'un cours où il n'est pas inscrit", function () {
    $cours = inscrireEtudiantEcheancier(
        User::factory()->create(['role' => 'etudiant']),
        User::factory()->create(['role' => 'enseignant']),
        'Histoire',
    );

    $this->actingAs(User::factory()->create(['role' => 'etudiant']))
        ->get("/etudiant/echeancier/{$cours->id}")
        ->assertForbidden();
});

test("l'échéancier d'un cours verrouillé affiche la page de cours verrouillé", function () {
    $etudiant = User::factory()->create(['role' => 'etudiant']);
    $cours = inscrireEtudiantEcheancier($etudiant, User::factory()->create(['role' => 'enseignant']), 'Histoire');
    $cours->update(['is_verrouille' => true]);

    $this->actingAs($etudiant)
        ->get("/etudiant/echeancier/{$cours->id}")
        ->assertForbidden()
        ->assertInertia(fn ($page) => $page->component('Cours/Verrouille'));
});

test("les pages d'échéancier étudiant sont réservées aux étudiants", function () {
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $cours = Cours::create(['nom_cours' => 'Histoire', 'code' => '330-EC', 'groupe' => '01', 'enseignant_id' => $enseignant->id]);

    $this->actingAs($enseignant)->get('/etudiant/echeancier')->assertRedirect(route('dashboard'));
    $this->actingAs($enseignant)->get("/etudiant/echeancier/{$cours->id}")->assertRedirect(route('dashboard'));
});
