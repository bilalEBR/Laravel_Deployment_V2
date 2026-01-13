<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;

class AttendanceController extends Controller
{
    /**
     * Display a listing of staff attendance.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        // Get the authenticated user
        $authUser = $request->user();

        // Filter staff by roles (Manager, Waiter, Kitchen, Cashier)
        // Adjust role_ids according to your DB if needed
        $staffRoleIds = [3, 4, 5, 6]; // manager, waiter, kitchen, cashier

        // Optionally filter by hotel if auth user is hotel_admin or manager
        $query = User::whereIn('role_id', $staffRoleIds);

        if (in_array($authUser->role_id, [2, 3])) { // hotel_admin or manager
            $query->where('hotel_id', $authUser->hotel_id);
        }

        // Load attendance records if you have a relation table
        // Assuming User has relation: attendanceRecords()
        $staffAttendance = $query->with('attendanceRecords')->get();

        return response()->json([
            'message' => 'Staff attendance retrieved successfully',
            'data' => $staffAttendance
        ]);
    }
}
