<?php

namespace App\Http\Controllers;

use Exception;
use App\Models\Feedback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\StoreFeedBackRequest;
use App\Http\Requests\UpdateFeedBackRequest;
use App\Services\PermissionService;

class FeedbackController extends Controller
{
    /**
     * Public feedback for guests (no authentication required)
     */

 public function public_feedback()
    {
        // $this->authorize('viewAny', Feedback::class);
        try {
            $feedbacks = Feedback::with('menuitem:item_id,item_name','hotel:hotel_id,hotel_name')->get();
            return response()->json([
                'feedbacks_count' => $feedbacks->count(),
                'feedbacks' => $feedbacks,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Feedback Retrieval Failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }




    public function publicFeedback(Request $request)
    {
        try {
            $validated = $request->validate([
                'hotel_id' => 'required|exists:hotels,hotel_id',
                'item_id' => 'nullable|exists:menu_items,item_id',
            ]);

            $query = Feedback::where('hotel_id', $validated['hotel_id'])
                ->where('is_verified', true) // Only show verified feedback
                ->with(['menuitem' => function($q) {
                    $q->select('item_id', 'item_name', 'unit_price', 'item_description', 'category_id');
                }]);

            // Filter by item_id if provided
            if (isset($validated['item_id'])) {
                $query->where('item_id', $validated['item_id']);
            }

            $feedbacks = $query->orderBy('created_at', 'desc')->get();

            return response()->json([
                'success' => true,
                'feedbacks_count' => $feedbacks->count(),
                'feedbacks' => $feedbacks,
                'hotel_id' => $validated['hotel_id'],
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch feedback',
                'error' => $e->getMessage(),
            ], 500);
        }
    }




    /**
     * Display a listing of the resource (hotel-scoped).
     */
   public function index(Request $request)
{
    try {
        $user = Auth::user();

        // Check if hotel_id is provided in the request
        if (!$request->has('hotel_id') || !$request->hotel_id) {
            return response()->json([
                'success' => false,
                'message' => 'hotel_id parameter is required',
            ], 400);
        }

        // Validate that the user has permission to access this hotel's feedback
        // If you want to restrict access based on user's hotel, uncomment and modify this:

        // if (!PermissionService::isSuperAdmin($user) && $user->hotel_id != $request->hotel_id) {
        //     return response()->json([
        //         'success' => false,
        //         'message' => 'You do not have permission to access feedback for this hotel',
        //     ], 403);
        // }

        // Get feedback for the specified hotel
        // If you have a relationship with menuitem, uncomment this:
        $feedbacks = Feedback::where('hotel_id', $request->hotel_id)
            ->with(['menuitem' => function($q) {
                $q->select('item_id', 'item_name', 'unit_price', 'item_description');
            }])
            ->orderBy('created_at', 'desc')
            ->get();



        return response()->json([
            'success' => true,
            'feedbacks_count' => $feedbacks->count(),
            'feedbacks' => $feedbacks,
        ], 200);
    } catch (Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Feedback Retrieval Failed',
            'error' => $e->getMessage(),
        ], 500);
    }
}

public function itemFeedback(Request $request){
     try {

        $user = Auth::user();
         $request->validate([
                'item_id' => 'required|exists:menu_items,item_id',
            ]);
        // Check if hotel_id is provided in the request
        if (!$request->has('item_id') || !$request->item_id) {
            return response()->json([
                'success' => false,
                'message' => 'item_id parameter is required',
            ], 400);
        }

        // Validate that the user has permission to access this hotel's feedback
        // If you want to restrict access based on user's hotel, uncomment and modify this:

        // if (!PermissionService::isSuperAdmin($user) && $user->hotel_id != $request->hotel_id) {
        //     return response()->json([
        //         'success' => false,
        //         'message' => 'You do not have permission to access feedback for this hotel',
        //     ], 403);
        // }

        // Get feedback for the specified hotel
        // If you have a relationship with menuitem, uncomment this:
        $feedbacks = Feedback::where('item_id', $request->item_id)
            ->orderBy('created_at', 'desc')
            ->get();



        return response()->json([
            'success' => true,
            'feedbacks_count' => $feedbacks->count(),
            'feedbacks' => $feedbacks,
        ], 200);
    } catch (Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Feedback Retrieval Failed',
            'error' => $e->getMessage(),
        ], 500);
    }
}

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreFeedBackRequest $request)
    {
        // $this->authorize('create', Feedback::class);
        try {
            $feedback = Feedback::create($request->validated());
            return response()->json([
                'message' => 'Feedback Created Successfully',
                'feedback' => $feedback,
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Feedback Creation Failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource (hotel-scoped).
     */
    public function show(string $id)
    {
        try {
            $user = Auth::user();

            $query = Feedback::where('feedback_id', $id)
                ->with(['menuitem' => function($q) {
                    $q->select('item_id', 'item_name', 'unit_price', 'item_description', 'category_id');
                }]);

            // Apply hotel scoping
            if (!PermissionService::isSuperAdmin($user)) {
                if (!$user->hotel_id) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No hotel associated with your account',
                    ], 400);
                }
                $query->where('hotel_id', $user->hotel_id);
            }

            $feedback = $query->firstOrFail();

            return response()->json([
                'success' => true,
                'feedback' => $feedback,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Feedback not found or access denied',
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateFeedBackRequest $request, string $id)
    {

        try {
            $feedback = Feedback::findOrFail($id);
            // $this->authorize('update', $feedback);
            $feedback->update($request->validated());
            return response()->json([
                'message' => 'Feedback Updated Successfully',
                'feedback' => $feedback,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Feedback Update Failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     * Only Hotel Admin (role_id=2) can delete feedback.
     */
    public function destroy(string $id)
    {
        try {
            $user = Auth::user();

            // Only Hotel Admin can delete feedback
            if (!PermissionService::isHotelAdmin($user)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Only Hotel Admins can delete feedback',
                ], 403);
            }

            $query = Feedback::where('feedback_id', $id);

            // Apply hotel scoping
            if (!$user->hotel_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'No hotel associated with your account',
                ], 400);
            }

            $query->where('hotel_id', $user->hotel_id);

            $feedback = $query->first();

            if (!$feedback) {
                return response()->json([
                    'success' => false,
                    'message' => 'Feedback not found or access denied',
                ], 404);
            }

            $feedback->delete();

            return response()->json([
                'success' => true,
                'message' => 'Feedback Deleted Successfully',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Feedback Deletion Failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Verify feedback (mark as verified).
     * Only Hotel Admin can verify feedback.
     */
    public function verify(string $id)
    {
        try {
            $user = Auth::user();

            // Only Hotel Admin can verify feedback
            if (!PermissionService::isHotelAdmin($user)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Only Hotel Admins can verify feedback',
                ], 403);
            }

            $query = Feedback::where('feedback_id', $id);

            // Apply hotel scoping
            if (!$user->hotel_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'No hotel associated with your account',
                ], 400);
            }

            $query->where('hotel_id', $user->hotel_id);

            $feedback = $query->first();

            if (!$feedback) {
                return response()->json([
                    'success' => false,
                    'message' => 'Feedback not found or access denied',
                ], 404);
            }

            $feedback->is_verified = true;
            $feedback->save();

            return response()->json([
                'success' => true,
                'message' => 'Feedback verified successfully',
                'feedback' => $feedback,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Feedback verification failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Unverify feedback (mark as not verified).
     * Only Hotel Admin can unverify feedback.
     */
    public function unverify(string $id)
    {
        try {
            $user = Auth::user();

            // Only Hotel Admin can unverify feedback
            if (!PermissionService::isHotelAdmin($user)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Only Hotel Admins can unverify feedback',
                ], 403);
            }

            $query = Feedback::where('feedback_id', $id);

            // Apply hotel scoping
            if (!$user->hotel_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'No hotel associated with your account',
                ], 400);
            }

            $query->where('hotel_id', $user->hotel_id);

            $feedback = $query->first();

            if (!$feedback) {
                return response()->json([
                    'success' => false,
                    'message' => 'Feedback not found or access denied',
                ], 404);
            }

            $feedback->is_verified = false;
            $feedback->save();

            return response()->json([
                'success' => true,
                'message' => 'Feedback unverified successfully',
                'feedback' => $feedback,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Feedback unverification failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
