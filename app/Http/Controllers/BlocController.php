<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBlocRequest;
use App\Http\Requests\UpdateBlocRequest;
use App\Models\Bloc;
use App\Http\Resources\BlocResource;
use Illuminate\Http\Request;
use App\Models\Vaccin;

class BlocController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return BlocResource::collection(Bloc::with('vaccins')->paginate(10));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreBlocRequest $request)
    {
        return new BlocResource(Bloc::create($request->validated()));
    }

    /**
     * Display the specified resource.
     */
    public function show(Bloc $bloc)
    {
        return new BlocResource($bloc->load('vaccins'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateBlocRequest $request, Bloc $bloc)
    {
        $bloc->update($request->validated());
        return new BlocResource($bloc);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Bloc $bloc)
    {
        if ($bloc->produits()->exists()) {
            return response()->json(['message' => 'Ce bloc contient encore desproduits'], 409);
        }
        $bloc->delete();
        return response()->noContent();
    }

    public function administrer(Request $request, Bloc $bloc){
        $data = $request->validate(['vaccin_ids' => 'required|array|min:1','vaccin_ids.*' => 'exists:vaccins,id',]);
        $bloc->vaccins()->syncWithoutDetaching($data['vaccin_ids']);
        return new BlocResource($bloc->load('vaccins'));
    }
    public function retirerVaccin(Bloc $bloc, Vaccin $vaccin){
        $bloc->vaccins()->detach($vaccin->id);
        return response()->noContent();
    }
}
