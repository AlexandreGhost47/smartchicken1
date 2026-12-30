<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProduitRequest;
use App\Http\Requests\UpdateProduitRequest;
use App\Http\Resources\ProduitResource;
use App\Models\Produit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProduitController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'bloc_id' => ['sometimes', 'integer', 'exists:blocs,id'],
            'type_produit' => ['sometimes', 'string', 'max:100'],
            'search' => ['sometimes', 'string', 'max:255'],
            'en_stock' => ['sometimes', Rule::in(['true', 'false', '1', '0', true, false, 1, 0])],
            'tri' => ['sometimes', Rule::in(['created_at', 'prix_produit', 'label_produit'])],
            'ordre' => ['sometimes', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $sort = $filters['tri'] ?? 'created_at';
        $direction = $filters['ordre'] ?? 'desc';

        $produits = Produit::with('bloc', 'user')
            ->when(isset($filters['bloc_id']), fn ($query) => $query->where('bloc_id', $filters['bloc_id']))
            ->when(isset($filters['type_produit']), fn ($query) => $query->where('type_produit', $filters['type_produit']))
            ->when(isset($filters['search']), fn ($query) => $query->where('label_produit', 'like', '%'.$filters['search'].'%'))
            ->when(
                isset($filters['en_stock']),
                fn ($query) => $query->where(
                    'quantite_produit',
                    filter_var($filters['en_stock'], FILTER_VALIDATE_BOOLEAN) ? '>' : '=',
                    0
                )
            )
            ->orderBy($sort, $direction)
            ->when($sort !== 'id', fn ($query) => $query->orderBy('id', $direction))
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return ProduitResource::collection($produits);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProduitRequest $request)
    {
        $produit = $request->user()->produits()->create($request->validated());

        return new ProduitResource($produit->load('bloc', 'user'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Produit $produit)
    {
        return new ProduitResource($produit->load('bloc', 'user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProduitRequest $request, Produit $produit)
    {
        $produit->update($request->validated());

        return new ProduitResource($produit->load('bloc', 'user'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Produit $produit)
    {
        try {
            DB::transaction(function () use ($produit) {

                $produit = Produit::whereKey($produit->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($produit->lignesCommande()->exists()) {
                    abort(
                        409,
                        'Impossible de supprimer ce produit : il est associé à une ou plusieurs commandes.'
                    );
                }

                $produit->delete();
            });

            return response()->noContent();

        } catch (QueryException $exception) {

            // Protection supplémentaire en cas de conflit avec une clé étrangère.
            if ($exception->getCode() === '23000') {
                return response()->json([
                    'message' => 'Impossible de supprimer ce produit car il est utilisé dans une commande.',
                ], 409);
            }

            throw $exception;
        }
    }
}
