<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommandeResource extends JsonResource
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
            'date_commande' => $this->date_commande,
            'total_commande' => $this->total_commande,
            'statut_commande' => $this->statut_commande,
            'client' => $this->whenLoaded('user', fn () => $this->user->nom_user),
        ];
    }
}
