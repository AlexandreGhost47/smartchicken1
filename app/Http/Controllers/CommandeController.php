<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommandeRequest;
use App\Http\Requests\UpdateCommandeRequest;
use App\Models\Commande;
use Illuminate\Http\Request;
use App\Http\Resources\CommandeResource;

class CommandeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $commandes = Commande::with('user')
            ->when(
                ! $request->user()->hasPermission('commandes.gerer'),
                fn ($q) => $q->where('user_id', $request->user()->id)
            )
            ->when($request->statut_commande, fn ($q, $s) => $q->where('statut_commande', $s))
            ->latest()
            ->paginate(10);
        return CommandeResource::collection($commandes);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCommandeRequest $request)
    {
        $commande = $request->user()->commandes()->create([
            'date_commande' => $request->date_commande ?? now()->toDateString(),
            'total_commande' => $request->total_commande,
            'statut_commande' => 'en_attente',
        ]);
        return new CommandeResource($commande->load('user'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Commande $commande)
    {
         abort_if(
            $commande->user_id !== $request->user()->id
            && ! $request->user()->hasPermission('commandes.gerer'),403
        );

        return new CommandeResource($commande->load('user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCommandeRequest $request, Commande $commande)
    {
        abort_if(
            $commande->user_id !== $request->user()->id
            && ! $request->user()->hasPermission('commandes.gerer'),
            403
        );

        $commande->update($request->validated());

        return new CommandeResource($commande->load('user'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Commande $commande)
    {
        abort_if(
            $commande->user_id !== $request->user()->id
            && ! $request->user()->hasPermission('commandes.gerer'),
            403
        );

        $commande->delete();

        return response()->noContent();
    }
}
