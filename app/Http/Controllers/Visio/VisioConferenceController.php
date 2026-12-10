<?php

namespace App\Http\Controllers\Visio;

use App\Actions\PlanifierVisioConference;
use App\Http\Controllers\Controller;
use App\Http\Requests\Visio\StoreVisioConferenceGestionRequest;
use App\Http\Requests\Visio\StoreVisioConferenceRequest;
use App\Http\Requests\Visio\UpdateVisioConferenceRequest;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\VisioConference;
use App\Services\ListeVisiosEnseignant;
use App\Services\OptionsCoursEnseignant;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Visioconférences : liste de l'enseignant, et création, modification et suppression dans un cours.
 */
class VisioConferenceController extends Controller
{
    /**
     * Affiche la page Visioconférences de l'enseignant connecté.
     */
    public function index(
        ListeVisiosEnseignant $listeVisiosEnseignant,
        OptionsCoursEnseignant $optionsCoursEnseignant,
    ): Response {
        return Inertia::render('Enseignant/Visios/Index', [
            'visios' => $listeVisiosEnseignant->obtenirVisios(auth()->user()),
            'cours' => $optionsCoursEnseignant->ObtenirCoursAvecGroupesParEnseignant(auth()->user()),
        ]);
    }

    /**
     * Crée une visioconférence dans le cours de l'URL, pour tout le cours ou pour un groupe.
     *
     * Accessible à l'enseignant du cours et aux membres du groupe ciblé (VisioConferencePolicy::create).
     *
     * @throws AuthorizationException
     */
    public function store(
        StoreVisioConferenceRequest $request,
        Cours $cours,
        PlanifierVisioConference $planifierVisioConference,
    ): RedirectResponse {
        $data = $request->validated();
        $groupe = Groupe::find($data['groupe_id'] ?? null);

        $this->authorize('create', [VisioConference::class, $cours, $groupe]);

        $planifierVisioConference->execute($cours, $groupe, $request->user(), $data);

        return back()->with('success', __('visio.created'));
    }

    /**
     * Crée une visioconférence depuis la page de gestion, dans le cours choisi dans le formulaire.
     *
     * @throws AuthorizationException
     */
    public function storeGestion(
        StoreVisioConferenceGestionRequest $request,
        PlanifierVisioConference $planifierVisioConference,
    ): RedirectResponse {
        $data = $request->validated();
        $cours = Cours::findOrFail($data['cours_id']);
        $groupe = Groupe::find($data['groupe_id'] ?? null);

        $this->authorize('create', [VisioConference::class, $cours, $groupe]);

        $planifierVisioConference->execute($cours, $groupe, $request->user(), $data);

        return back()->with('success', __('visio.created'));
    }

    /**
     * Met à jour une visioconférence existante (titre, date planifiée, URL enregistrement).
     *
     * Les données sont validées par UpdateVisioConferenceRequest.
     */
    public function update(UpdateVisioConferenceRequest $request, Cours $cours, VisioConference $visio): RedirectResponse
    {
        $data = $request->validated();

        $visio->update($data);

        return back()->with('success', __('visio.updated'));
    }

    /**
     * Supprime une visioconférence.
     *
     * @throws HttpException si la visio n'appartient pas au cours
     * @throws AuthorizationException
     */
    public function destroy(Cours $cours, VisioConference $visio): RedirectResponse
    {
        abort_if($visio->cours_id !== $cours->id, 404);
        $this->authorize('delete', $visio);

        $visio->delete();

        return back()->with('success', __('visio.deleted'));
    }
}
