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
 * Inscrit l'étudiant dans un nouveau cours et retourne le cours et sa classe.
 *
 * @return array{cours: Cours, classe: Classe}
 */
function inscrireEtudiantCours(User $etudiant, User $enseignant, string $nom): array
{
    $cours = Cours::create(['nom_cours' => $nom, 'code' => '330-'.substr($nom, 0, 2), 'groupe' => '01', 'enseignant_id' => $enseignant->id]);
    $classe = Classe::create(['cours_id' => $cours->id]);
    $classe->etudiants()->attach($etudiant->id);

    return compact('cours', 'classe');
}

test("la page Mes cours présente chaque cours avec la classe, le groupe, l'aîné, les projets accessibles et l'avancement de l'échéancier", function () {
    $enseignant = User::factory()->create(['role' => 'enseignant', 'prenom' => 'Marie', 'nom' => 'Tremblay']);
    $etudiant = User::factory()->create(['role' => 'etudiant']);
    $temoin = User::factory()->create(['role' => 'personne_agee']);
    ['cours' => $cours, 'classe' => $classe] = inscrireEtudiantCours($etudiant, $enseignant, 'Histoire');

    // Un premier groupe d'un autre étudiant : celui de l'étudiant porte le numéro 2
    Groupe::create(['classe_id' => $classe->id, 'created_by' => $enseignant->id]);
    $groupe = Groupe::create(['classe_id' => $classe->id, 'created_by' => $etudiant->id, 'personne_agee_id' => $temoin->id]);
    $groupe->membres()->attach($etudiant->id);

    $accessible = TypeProjet::create(['enseignant_id' => $enseignant->id, 'cours_id' => $cours->id, 'nom' => 'Récit de vie', 'accessible' => true]);
    ProjetRecherche::create(['groupe_id' => $groupe->id, 'type_projet_id' => $accessible->id, 'titre_projet' => 'Les filatures']);
    $cache = TypeProjet::create(['enseignant_id' => $enseignant->id, 'cours_id' => $cours->id, 'nom' => 'Caché', 'accessible' => false]);
    ProjetRecherche::create(['groupe_id' => $groupe->id, 'type_projet_id' => $cache->id]);

    $cochee = EcheancierEtape::create(['cours_id' => $cours->id, 'semaine' => 1, 'etape' => 'Sujet', 'ordre' => 1]);
    EcheancierEtudiantProgress::create(['echeancier_etape_id' => $cochee->id, 'user_id' => $etudiant->id, 'is_done' => true]);
    EcheancierEtape::create(['cours_id' => $cours->id, 'semaine' => 2, 'etape' => 'Entrevue', 'ordre' => 1]);
    EcheancierEtape::create(['cours_id' => $cours->id, 'semaine' => 3, 'etape' => 'Rédaction', 'ordre' => 1]);

    $this->actingAs($etudiant)
        ->get('/etudiant/cours')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Etudiant/Cours/Index')
            ->has('cours', 1)
            ->where('cours.0', [
                'id' => $cours->id,
                'nom_cours' => 'Histoire',
                'code' => $cours->code,
                'groupe' => '01',
                'enseignant' => ['prenom' => 'Marie', 'nom' => 'Tremblay'],
                'classe_id' => $classe->id,
                'mon_groupe' => ['id' => $groupe->id, 'numero' => 2],
                'temoin' => $temoin->only('prenom', 'nom'),
                'projets' => ['Les filatures'],
                'echeancier' => ['faites' => 1, 'total' => 3],
            ])
        );
});

test("un cours sans groupe ni échéancier s'affiche quand même, trié par nom, sans les cours verrouillés", function () {
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $etudiant = User::factory()->create(['role' => 'etudiant']);
    inscrireEtudiantCours($etudiant, $enseignant, 'Sociologie');
    ['cours' => $histoire] = inscrireEtudiantCours($etudiant, $enseignant, 'Histoire');
    inscrireEtudiantCours($etudiant, $enseignant, 'Verrouillé')['cours']->update(['is_verrouille' => true]);

    $this->actingAs($etudiant)
        ->get('/etudiant/cours')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('cours', 2)
            ->where('cours.0.id', $histoire->id)
            ->where('cours.0.mon_groupe', null)
            ->where('cours.0.temoin', null)
            ->where('cours.0.projets', [])
            ->where('cours.0.echeancier', ['faites' => 0, 'total' => 0])
            ->where('cours.1.nom_cours', 'Sociologie')
        );
});

test('la page Mes cours est réservée aux étudiants', function () {
    $this->actingAs(User::factory()->create(['role' => 'enseignant']))
        ->get('/etudiant/cours')
        ->assertRedirect(route('dashboard'));
});

test("l'accueil étudiant n'expose plus la liste des cours", function () {
    $this->actingAs(User::factory()->create(['role' => 'etudiant']))
        ->get('/cours')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->missing('cours'));
});
