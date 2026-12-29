<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVaccinRequest;
use App\Http\Requests\UpdateVaccinRequest;
use App\Models\Vaccin;
use App\Http\Resources\VaccinResource;
use Illuminate\Http\Request;

class VaccinController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return VaccinResource::collection(Vaccin::paginate(10));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreVaccinRequest $request)
    {
        return new VaccinResource(Vaccin::create($request->validated()));
    }

    /**
     * Display the specified resource.
     */
    public function show(Vaccin $vaccin)
    {
        return new VaccinResource($vaccin);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateVaccinRequest $request, Vaccin $vaccin)
    {
        $vaccin->update($request->validated());
        return new VaccinResource($vaccin);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Vaccin $vaccin)
    {
        $vaccin->delete();
        return response()->noContent();
    }
}
