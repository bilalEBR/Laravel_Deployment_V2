<?php

namespace App\Http\Controllers;

use App\Models\UnitOfMeasurement;
use App\Http\Requests\StoreUnitOfMeasurementRequest;
use App\Http\Requests\UpdateUnitOfMeasurementRequest;
use Exception;
class UnitOfMeasurementController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // $this->authorize('viewAny', UnitOfMeasurement::class);
        try {
            $unit_of_measurements = UnitOfMeasurement::get();
            return response()->json([
                'unit_of_measurements' => $unit_of_measurements,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Unit of Measurement Retrieval Failed',
                'error' => $e->getMessage(),
            ], 500);
        }
        //
    }
 

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUnitOfMeasurementRequest $request)
    {
        // $this->authorize('create', UnitOfMeasurement::class);
        try {
            $unit_of_measurement = UnitOfMeasurement::create($request->validated());
            return response()->json([
                'message' => 'Unit of Measurement Created Successfully',
                'unit_of_measurement' => $unit_of_measurement,
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Unit of Measurement Creation Failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(UnitOfMeasurement $unitOfMeasurement)
    {
        // $this->authorize('view', UnitOfMeasurement::class);
        try {
            $unit_of_measurement = UnitOfMeasurement::findOrFail($unitOfMeasurement->id);
            return response()->json([
                'unit_of_measurement' => $unit_of_measurement,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Unit of Measurement Retrieval Failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUnitOfMeasurementRequest $request, UnitOfMeasurement $unitOfMeasurement)
    {
        // $this->authorize('update', UnitOfMeasurement::class);
        try {
            $unit_of_measurement = UnitOfMeasurement::findOrFail($unitOfMeasurement->id);
            $unit_of_measurement->update($request->validated());
            return response()->json([
                'message' => 'Unit of Measurement Updated Successfully',
                'unit_of_measurement' => $unit_of_measurement,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Unit of Measurement Update Failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(UnitOfMeasurement $unitOfMeasurement)
    {
        //
        try {
            $unit_of_measurement = UnitOfMeasurement::findOrFail($unitOfMeasurement->id);
            $unit_of_measurement->delete();
            return response()->json([
                'message' => 'Unit of Measurement Deleted Successfully',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Unit of Measurement Deletion Failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
