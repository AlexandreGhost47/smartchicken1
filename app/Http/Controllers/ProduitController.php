<?php

namespace App\Http\Controllers;

use App\Models\Produit;
use Illuminate\Http\Request;
use App\Http\Requests\StoreProduitRequest;
use App\Http\Requests\UpdateProduitRequest;
use App\Http\Resources\ProduitResource;


class ProduitController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $produits = Produit::with('bloc', 'user')
            ->when($request->bloc_id, fn ($q, $bloc) => $q->where('bloc_id',$bloc))
            ->when($request->type_produit, fn ($q, $type) => $q->where('type_produit', $type))
            ->when($request->search, fn ($q, $s) => $q->where('label_produit','like', '%'.$s.'%'))
            ->latest()
            ->paginate(10);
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
        $produit->delete();
        return response()->noContent();
    }
}
