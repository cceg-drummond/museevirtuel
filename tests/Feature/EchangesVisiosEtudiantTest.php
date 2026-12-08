<?php

use App\Models\Classe;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\GroupeEchange;
use App\Models\User;
use App\Models\VisioConference;

/**
 * Crée un cours, sa classe où l'étudiant est inscrit, et un groupe dont il est membre.
 *
 * @return array{cours: Cours, classe: Classe, groupe: Groupe}
 */
function creerGroupeEtudiant(User $etudiant, User $enseignant, string $code, ?User $temoin = null): array
{
    $cours = Cours::create(['nom_cours' => "Cours {$code}", 'code' => $code, 'groupe' => '01', 'enseignant_id' => $enseignant->id]);
    $classe = Classe::create(['cours_id' => $cours->id]);
    $classe->etudiants()->attach($etudiant->id);
    $groupe = Groupe::create(['classe_id' => $classe->id, 'created_by' => $etudiant->id, 'personne_agee_id' => $temoin?->id]);
    $groupe->membres()->attach($etudiant->id);

    return compact('cours', 'classe', 'groupe');
}

test('la page Échanges présente les conversations des groupes de l’étudiant avec leur aîné', function () {
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $etudiant = User::factory()->create(['role' => 'etudiant']);
    $temoin = User::factory()->create(['role' => 'personne_agee', 'prenom' => 'Thérèse', 'nom' => 'Bouchard']);

    ['cours' => $cours, 'groupe' => $groupe] = creerGroupeEtudiant($etudiant, $enseignant, '330-AA', $temoin);
    GroupeEchange::create(['groupe_id' => $groupe->id, 'auteur_id' => $temoin->id, 'contenu' => '<p>Bonjour les jeunes !</p>']);

    // Sans aîné ni message : pas de conversation
    creerGroupeEtudiant($etudiant, $enseignant, '330-BB');
    // Cours verrouillé : masqué
    creerGroupeEtudiant($etudiant, $enseignant, '330-CC', $temoin)['cours']->update(['is_verrouille' => true]);
    // Groupe d'un autre étudiant : masqué
    creerGroupeEtudiant(User::factory()->create(['role' => 'etudiant']), $enseignant, '330-DD', $temoin);

    $this->actingAs($etudiant)
        ->get('/etudiant/echanges')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Etudiant/Echanges/Index')
            ->has('conversations', 1)
            ->where('conversations.0.groupe', ['id' => $groupe->id, 'numero' => 1])
            ->where('conversations.0.cours.id', $cours->id)
            ->where('conversations.0.temoin', $temoin->only('id', 'prenom', 'nom'))
            ->where('conversations.0.messages_count', 1)
            ->where('conversations.0.dernier_message.extrait', 'Bonjour les jeunes !')
            ->where('conversations.0.dernier_message.auteur', ['prenom' => 'Thérèse', 'nom' => 'Bouchard'])
        );
});

test('la page Visioconférences présente les visios du cours et du groupe de l’étudiant, passées comprises', function () {
    $enseignant = User::factory()->create(['role' => 'enseignant']);
    $etudiant = User::factory()->create(['role' => 'etudiant']);
    ['cours' => $cours, 'classe' => $classe, 'groupe' => $groupe] = creerGroupeEtudiant($etudiant, $enseignant, '330-AA');
    $autreGroupe = Groupe::create(['classe_id' => $classe->id, 'created_by' => $enseignant->id]);
    $verrouille = creerGroupeEtudiant($etudiant, $enseignant, '330-BB')['cours'];
    $verrouille->update(['is_verrouille' => true]);

    $visio = fn (Cours $c, string $titre, $quand, ?int $groupeId = null) => VisioConference::create([
        'cours_id' => $c->id, 'groupe_id' => $groupeId, 'animateur_id' => $enseignant->id,
        'jitsi_room' => uniqid('salle-'), 'titre' => $titre, 'scheduled_at' => $quand,
    ]);
    $visio($cours, 'Passée', now()->subWeek(), null)->update(['ended_at' => now()->subWeek()]);
    $visio($cours, 'Tout le cours', now()->addDay());
    $visio($cours, 'Mon groupe', now()->addDays(2), $groupe->id);
    $visio($cours, 'Autre groupe', now()->addDay(), $autreGroupe->id);
    $visio($verrouille, 'Cours verrouillé', now()->addDay());

    $this->actingAs($etudiant)
        ->get('/etudiant/visios')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Etudiant/Visios/Index')
            ->has('visios', 3)
            ->where('visios.0.titre', 'Mon groupe')
            ->where('visios.0.groupe_numero', 1)
            ->where('visios.0.cours', $cours->only('id', 'nom_cours', 'code', 'groupe'))
            ->where('visios.1.titre', 'Tout le cours')
            ->where('visios.2.titre', 'Passée')
        );
});

test('les pages Échanges et Visioconférences étudiant sont réservées aux étudiants', function () {
    $enseignant = User::factory()->create(['role' => 'enseignant']);

    $this->actingAs($enseignant)->get('/etudiant/echanges')->assertRedirect(route('dashboard'));
    $this->actingAs($enseignant)->get('/etudiant/visios')->assertRedirect(route('dashboard'));
});
