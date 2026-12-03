<?php

use App\Models\Classe;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\ProjetRecherche;
use App\Models\TypeProjet;
use App\Models\User;

/**
 * Inscrit l'étudiant dans un nouveau cours et retourne le cours et sa classe.
 *
 * @return array{cours: Cours, classe: Classe}
 */
function inscrireEtudiantProjets(User $etudiant, User $enseignant, string $nom): array
{
    $cours = Cours::create(['nom_cours' => $nom, 'code' => '330-PR', 'groupe' => '01', 'enseignant_id' => $enseignant->id]);
    $classe = Classe::create(['cours_id' => $cours->id]);
    $classe->etudiants()->attach($etudiant->id);

    return compact('cours', 'classe');
}

/**
 * Crée un type de projet dans le cours.
 */
function creerTypeProjetEtudiant(Cours $cours, string $nom, bool $accessible = true): TypeProjet
{
    return TypeProjet::create(['enseignant_id' => $cours->enseignant_id, 'cours_id' => $cours->id, 'nom' => $nom, 'accessible' => $accessible]);
}

test('la page Mes projets présente une carte par cours avec le nombre de projets disponibles au groupe de l’étudiant', function () {
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $etudiant = User::factory()->create(['role' => 'etudiant']);
    ['cours' => $sociologie] = inscrireEtudiantProjets($etudiant, $enseignant, 'Sociologie');
    ['cours' => $histoire, 'classe' => $classe] = inscrireEtudiantProjets($etudiant, $enseignant, 'Histoire');
    inscrireEtudiantProjets($etudiant, $enseignant, 'Verrouillé')['cours']->update(['is_verrouille' => true]);
    Groupe::create(['classe_id' => $classe->id, 'created_by' => $etudiant->id])->membres()->attach($etudiant->id);

    creerTypeProjetEtudiant($histoire, 'Récit de vie');
    creerTypeProjetEtudiant($histoire, 'Caché', false);
    creerTypeProjetEtudiant($histoire, 'Ouvert à la classe', false)->classes()->attach($classe->id);
    creerTypeProjetEtudiant($histoire, 'Ouvert à une autre classe', false)
        ->classes()->attach(Classe::create(['cours_id' => $histoire->id])->id);

    $this->actingAs($etudiant)
        ->get('/etudiant/projets')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Etudiant/Projets/Index')
            ->has('cours', 2)
            ->where('cours.0', [
                'id' => $histoire->id,
                'nom_cours' => 'Histoire',
                'code' => '330-PR',
                'groupe' => '01',
                'projets_count' => 2,
            ])
            ->where('cours.1.id', $sociologie->id)
            ->where('cours.1.projets_count', 0)
        );
});

test('sans groupe, seuls les projets publiés pour tous comptent, sinon le cours en a 0', function () {
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $etudiant = User::factory()->create(['role' => 'etudiant']);
    ['cours' => $histoire, 'classe' => $classeHistoire] = inscrireEtudiantProjets($etudiant, $enseignant, 'Histoire');
    ['cours' => $sociologie, 'classe' => $classeSociologie] = inscrireEtudiantProjets($etudiant, $enseignant, 'Sociologie');

    creerTypeProjetEtudiant($histoire, 'Publié pour tous');
    creerTypeProjetEtudiant($histoire, 'Ouvert à la classe', false)->classes()->attach($classeHistoire->id);
    creerTypeProjetEtudiant($sociologie, 'Ouvert à la classe', false)->classes()->attach($classeSociologie->id);

    $this->actingAs($etudiant)
        ->get('/etudiant/projets')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('cours.0.id', $histoire->id)
            ->where('cours.0.projets_count', 1)
            ->where('cours.1.id', $sociologie->id)
            ->where('cours.1.projets_count', 0)
        );
});

test('les projets d’un cours sont ceux accessibles au groupe de l’étudiant, avec le projet déjà commencé', function () {
    $etudiant = User::factory()->create(['role' => 'etudiant']);
    ['cours' => $cours, 'classe' => $classe] = inscrireEtudiantProjets($etudiant, User::factory()->create(['role' => 'enseignant']), 'Histoire');

    Groupe::create(['classe_id' => $classe->id, 'created_by' => $cours->enseignant_id]);
    $groupe = Groupe::create(['classe_id' => $classe->id, 'created_by' => $etudiant->id]);
    $groupe->membres()->attach($etudiant->id);

    $commence = creerTypeProjetEtudiant($cours, 'Récit de vie');
    ProjetRecherche::create(['groupe_id' => $groupe->id, 'type_projet_id' => $commence->id, 'titre_projet' => 'Les filatures']);
    $nouveau = creerTypeProjetEtudiant($cours, 'Portrait');
    creerTypeProjetEtudiant($cours, 'Caché', false);

    $this->actingAs($etudiant)
        ->get("/etudiant/projets/{$cours->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Etudiant/Projets/Show')
            ->where('cours', $cours->only('id', 'nom_cours', 'code', 'groupe'))
            ->where('groupe', ['id' => $groupe->id, 'classe_id' => $classe->id, 'numero' => 2])
            ->has('projets', 2)
            ->where('projets.0.typeProjet.id', $commence->id)
            ->where('projets.0.projet.titre_projet', 'Les filatures')
            ->where('projets.1.typeProjet.id', $nouveau->id)
            ->where('projets.1.projet', null)
            ->where('projetsPublics', [])
        );
});

test("sans groupe, l'étudiant voit en lecture seule les projets du cours publiés pour tous", function () {
    $etudiant = User::factory()->create(['role' => 'etudiant']);
    ['cours' => $cours, 'classe' => $classe] = inscrireEtudiantProjets($etudiant, User::factory()->create(['role' => 'enseignant']), 'Histoire');
    $public = TypeProjet::create([
        'enseignant_id' => $cours->enseignant_id, 'cours_id' => $cours->id, 'nom' => 'Musée virtuel',
        'description' => 'Exposition en ligne', 'accessible' => true, 'type' => 'musee',
    ]);
    creerTypeProjetEtudiant($cours, 'Ouvert à la classe', false)->classes()->attach($classe->id);
    creerTypeProjetEtudiant($cours, 'Caché', false);

    $this->actingAs($etudiant)
        ->get("/etudiant/projets/{$cours->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('groupe', null)
            ->where('projets', [])
            ->where('projetsPublics', [
                ['id' => $public->id, 'nom' => 'Musée virtuel', 'description' => 'Exposition en ligne', 'type' => 'musee'],
            ])
        );
});

test("un étudiant ne peut pas consulter les projets d'un cours où il n'est pas inscrit, ni d'un cours verrouillé", function () {
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $etudiant = User::factory()->create(['role' => 'etudiant']);
    ['cours' => $autreCours] = inscrireEtudiantProjets(User::factory()->create(['role' => 'etudiant']), $enseignant, 'Autre');
    ['cours' => $verrouille] = inscrireEtudiantProjets($etudiant, $enseignant, 'Verrouillé');
    $verrouille->update(['is_verrouille' => true]);

    $this->actingAs($etudiant)->get("/etudiant/projets/{$autreCours->id}")->assertForbidden();
    $this->actingAs($etudiant)
        ->get("/etudiant/projets/{$verrouille->id}")
        ->assertForbidden()
        ->assertInertia(fn ($page) => $page->component('Cours/Verrouille'));
});

test('les pages Mes projets sont réservées aux étudiants', function () {
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $cours = Cours::create(['nom_cours' => 'Histoire', 'code' => '330-PR', 'groupe' => '01', 'enseignant_id' => $enseignant->id]);

    $this->actingAs($enseignant)->get('/etudiant/projets')->assertRedirect(route('dashboard'));
    $this->actingAs($enseignant)->get("/etudiant/projets/{$cours->id}")->assertRedirect(route('dashboard'));
});

test("l'accueil étudiant n'expose plus la liste des projets", function () {
    $this->actingAs(User::factory()->create(['role' => 'etudiant']))
        ->get('/cours')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->missing('projets'));
});
