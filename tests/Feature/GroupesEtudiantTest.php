<?php

use App\Models\Classe;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\GroupeTache;
use App\Models\TypeProjet;
use App\Models\TypeProjetTache;
use App\Models\User;

/**
 * Inscrit l'étudiant dans un nouveau cours et retourne le cours et sa classe.
 *
 * @return array{cours: Cours, classe: Classe}
 */
function inscrireEtudiantGroupes(User $etudiant, User $enseignant, string $nom): array
{
    $cours = Cours::create(['nom_cours' => $nom, 'code' => '330-GR', 'groupe' => '01', 'enseignant_id' => $enseignant->id]);
    $classe = Classe::create(['cours_id' => $cours->id]);
    $classe->etudiants()->attach($etudiant->id);

    return compact('cours', 'classe');
}

test("la page Mes groupes présente le groupe de l'étudiant dans chaque cours, avec ses membres, l'aîné et ses tâches à faire", function () {
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $etudiant = User::factory()->create(['role' => 'etudiant', 'prenom' => 'Léa', 'nom' => 'Gagnon']);
    $coequipier = User::factory()->create(['role' => 'etudiant', 'prenom' => 'Noé', 'nom' => 'Roy']);
    $temoin = User::factory()->create(['role' => 'personne_agee', 'prenom' => 'Thérèse', 'nom' => 'Bouchard']);
    ['cours' => $sociologie, 'classe' => $classeSociologie] = inscrireEtudiantGroupes($etudiant, $enseignant, 'Sociologie');
    ['cours' => $histoire, 'classe' => $classe] = inscrireEtudiantGroupes($etudiant, $enseignant, 'Histoire');
    inscrireEtudiantGroupes($etudiant, $enseignant, 'Verrouillé')['cours']->update(['is_verrouille' => true]);

    Groupe::create(['classe_id' => $classe->id, 'created_by' => $enseignant->id]);
    $groupe = Groupe::create(['classe_id' => $classe->id, 'created_by' => $etudiant->id, 'personne_agee_id' => $temoin->id]);
    $groupe->membres()->attach([$etudiant->id, $coequipier->id]);

    $typeProjet = TypeProjet::create(['enseignant_id' => $enseignant->id, 'cours_id' => $histoire->id, 'nom' => 'Récit de vie']);
    $tache = fn (string $titre, int $ordre) => TypeProjetTache::create(['type_projet_id' => $typeProjet->id, 'titre' => $titre, 'ordre' => $ordre]);
    GroupeTache::create(['tache_id' => $tache('Schéma', 1)->id, 'groupe_id' => $groupe->id, 'assigne_a' => $etudiant->id]);
    GroupeTache::create(['tache_id' => $tache('Questions', 2)->id, 'groupe_id' => $groupe->id, 'assigne_a' => $etudiant->id]);
    GroupeTache::create(['tache_id' => $tache('Lecture', 3)->id, 'groupe_id' => $groupe->id, 'assigne_a' => $etudiant->id, 'completed_at' => now()]);
    GroupeTache::create(['tache_id' => $tache('Conclusion', 4)->id, 'groupe_id' => $groupe->id, 'assigne_a' => $coequipier->id]);

    $this->actingAs($etudiant)
        ->get('/etudiant/groupes')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Etudiant/Groupes/Index')
            ->has('cours', 2)
            ->where('cours.0', [
                'id' => $histoire->id,
                'nom_cours' => 'Histoire',
                'code' => '330-GR',
                'groupe' => '01',
                'classe_id' => $classe->id,
                'mon_groupe' => [
                    'id' => $groupe->id,
                    'classe_id' => $classe->id,
                    'numero' => 2,
                    'membres' => [
                        ['id' => $etudiant->id, 'prenom' => 'Léa', 'nom' => 'Gagnon'],
                        ['id' => $coequipier->id, 'prenom' => 'Noé', 'nom' => 'Roy'],
                    ],
                    'temoin' => ['prenom' => 'Thérèse', 'nom' => 'Bouchard'],
                    'taches_a_faire' => 2,
                ],
            ])
            ->where('cours.1.id', $sociologie->id)
            ->where('cours.1.classe_id', $classeSociologie->id)
            ->where('cours.1.mon_groupe', null)
        );
});

test('la page Mes groupes est réservée aux étudiants', function () {
    $this->actingAs(User::factory()->create(['role' => 'enseignant']))
        ->get('/etudiant/groupes')
        ->assertRedirect(route('dashboard'));
});
