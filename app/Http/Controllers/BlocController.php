<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBlocRequest;
use App\Http\Requests\UpdateBlocRequest;
use App\Http\Resources\BlocResource;
use App\Models\Bloc;
use App\Models\Vaccin;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
        try {
            $wasDeleted = DB::transaction(function () use ($bloc): bool {
                $lockedBloc = Bloc::query()
                    ->lockForUpdate()
                    ->findOrFail($bloc->getKey());

                if ($lockedBloc->produits()->exists()) {
                    return false;
                }

                $lockedBloc->delete();

                return true;
            });
        } catch (QueryException $exception) {
            if (in_array((string) $exception->getCode(), ['23000', '23503'], true)) {
                return response()->json([
                    'message' => 'Impossible de supprimer ce bloc car il est encore utilisé.',
                ], 409);
            }

            throw $exception;
        }

        if (! $wasDeleted) {
            return response()->json([
                'message' => 'Impossible de supprimer ce bloc : il contient encore des produits.',
            ], 409);
        }

        return response()->noContent();
    }

    public function administrer(Request $request, Bloc $bloc)
    {
        $data = $request->validate([
            'vaccin_ids' => ['required', 'array', 'min:1'],
            'vaccin_ids.*' => ['required', 'integer', 'distinct', 'exists:vaccins,id'],
        ]);

        $bloc->vaccins()->syncWithoutDetaching($data['vaccin_ids']);

        return new BlocResource($bloc->load('vaccins'));
    }

    public function retirerVaccin(Bloc $bloc, Vaccin $vaccin)
    {
        $bloc->vaccins()->detach($vaccin->id);

        return response()->noContent();
    }
}
