<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use App\Mail\OtpMail;
use Carbon\Carbon;

class ForgotPasswordController extends Controller
{
    // 1. SEND OTP
    public function sendOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        $otp = rand(100000, 999999);
        
        // Use the new mobile_otps table
        DB::table('mobile_otps')->updateOrInsert(
            ['email' => $request->email],
            [
                'otp' => $otp, 
                'created_at' => now()
            ]
        );

        Mail::to($request->email)->send(new OtpMail($otp));

        return response()->json(['message' => 'OTP sent to your email.']);
    }

    // 2. VERIFY OTP
    // public function verifyOtp(Request $request)
    // {
    //     $request->validate([
    //         'email' => 'required|email',
    //         'otp' => 'required|numeric',
    //     ]);

    //     $record = DB::table('mobile_otps')
    //         ->where('email', $request->email)
    //         ->where('otp', $request->otp)
    //         ->first();

    //     if (!$record) {
    //         return response()->json(['message' => 'Invalid OTP.'], 422);
    //     }

    //     if (Carbon::parse($record->created_at)->addMinutes(10)->isPast()) {
    //         return response()->json(['message' => 'OTP has expired.'], 422);
    //     }

    //     return response()->json(['message' => 'OTP verified successfully.']);
    // }

    // 3. RESET PASSWORD
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'otp' => 'required|numeric',
            'password' => 'required|string|min:6|confirmed',
        ]);

        // Final verification of the OTP record
        $record = DB::table('mobile_otps')
            ->where('email', $request->email)
            ->where('otp', $request->otp)
            ->first();

        if (!$record || Carbon::parse($record->created_at)->addMinutes(10)->isPast()) {
            return response()->json(['message' => 'Invalid or expired OTP.'], 422);
        }

        // Update the password
        $user = User::where('email', $request->email)->first();
        $user->password = Hash::make($request->password);
        $user->save();

        // Delete the record so the OTP is "One-Time" only
        DB::table('mobile_otps')->where('email', $request->email)->delete();

        return response()->json(['message' => 'Password has been reset successfully.']);
    }
}