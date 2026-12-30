<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommandeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'date_commande' => $this->date_commande,

            'total_commande' => $this->total_commande,

            'statut_commande' => $this->statut_commande,

            'client' => $this->whenLoaded(
                'user',
                fn () => $this->user->nom_user
            ),

            'lignes' => $this->whenLoaded(
                'lignes',
                fn () => $this->lignes->map(fn ($ligne) => [
                    'produit_id' => $ligne->produit_id,
                    'produit' => $ligne->produit?->label_produit,
                    'quantite' => $ligne->quantite,
                    'prix_unitaire' => $ligne->prix_unitaire,
                    'sous_total' => round(
                        (float) $ligne->prix_unitaire * $ligne->quantite,
                        2
                    ),
                ])
            ),
        ];
    }
}
