<?php

use App\Models\EtudiantReference;
use App\Models\EtudiantZoteroCredential;
use App\Models\User;

test("la page Mes références présente les références de l'étudiant et l'état de Zotero", function () {
    $etudiant = User::factory()->create(['role' => 'etudiant']);
    $manuelle = EtudiantReference::create(['user_id' => $etudiant->id, 'titre' => 'Revue Historia', 'url' => 'https://historia.example', 'ordre' => 1]);
    EtudiantReference::create(['user_id' => $etudiant->id, 'titre' => 'Le Québec depuis 1930', 'zotero_item_key' => 'ABC12345', 'ordre' => 2]);
    EtudiantReference::create(['user_id' => User::factory()->create(['role' => 'etudiant'])->id, 'titre' => 'Autre étudiant', 'ordre' => 1]);
    $credential = EtudiantZoteroCredential::create(['user_id' => $etudiant->id, 'zotero_user_id' => '12345678', 'api_key' => 'cle', 'synchronise_le' => now()->subDay()]);

    $this->actingAs($etudiant)
        ->get('/etudiant/references')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Etudiant/References/Index')
            ->has('references', 2)
            ->where('references.0.id', $manuelle->id)
            ->where('references.0.titre', 'Revue Historia')
            ->where('references.0.url', 'https://historia.example')
            ->where('references.0.est_depuis_zotero', false)
            ->where('references.1.est_depuis_zotero', true)
            ->where('zoteroConfig', [
                'configure' => true,
                'synchronise_le' => $credential->fresh()->synchronise_le->toIso8601String(),
            ])
        );
});

test('la page Mes références indique Zotero non configuré pour un étudiant sans identifiants', function () {
    $this->actingAs(User::factory()->create(['role' => 'etudiant']))
        ->get('/etudiant/references')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('references', [])
            ->where('zoteroConfig', ['configure' => false, 'synchronise_le' => null])
        );
});

test('la page Mes références est réservée aux étudiants', function () {
    $this->actingAs(User::factory()->create(['role' => 'enseignant']))
        ->get('/etudiant/references')
        ->assertRedirect(route('dashboard'));
});

test("l'accueil étudiant n'expose plus les références ni la configuration Zotero", function () {
    $this->actingAs(User::factory()->create(['role' => 'etudiant']))
        ->get('/cours')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->missing('mesReferences')->missing('zoteroConfig'));
});
