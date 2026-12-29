<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProduitResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label_produit' => $this->label_produit,
            'description_produit' => $this->description_produit,
            'type_produit' => $this->type_produit,
            'quantite_produit' => $this->quantite_produit,
            'prix_produit' => $this->prix_produit,
            'bloc' => new BlocResource($this->whenLoaded('bloc')),
            'enregistre_par' => $this->whenLoaded('user', fn () => $this->user->nom_user),
        ];
    }
}
