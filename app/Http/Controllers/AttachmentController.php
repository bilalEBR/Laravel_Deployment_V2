<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Http\Requests\UpdateAttachmentRequest;
use Illuminate\Http\Request;
use Exception;

class AttachmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $attachments = Attachment::get();
            
            return response()->json([
                'attachments' => $attachments,
                'message' => 'Attachments Retrieved Successfully',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Attachment Retrieval Failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

     
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $attachment = Attachment::findOrFail($id);
            
            return response()->json([
                'attachment' => $attachment,
                'message' => 'Attachment Retrieved Successfully',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Attachment Retrieval Failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

     

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateAttachmentRequest $request, string $id)
    {
        try {
            $attachment = Attachment::findOrFail($id);
            $attachment->update($request->validated());
            
            return response()->json([
                'message' => 'Attachment Updated Successfully',
                'attachment' => $attachment,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Attachment Update Failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $attachment = Attachment::findOrFail($id);
            $attachment->delete();
            
            return response()->json([
                'message' => 'Attachment Deleted Successfully',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Attachment Deletion Failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
