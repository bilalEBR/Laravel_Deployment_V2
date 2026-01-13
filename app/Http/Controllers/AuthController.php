<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

class AuthController extends Controller
{
      public function signIn(Request $request){
        try {
            $request->validate([
                'email' => 'required|email',
                'password' => 'required',
            ]);
            $user = User::where('email',$request->email)->first();
            if(!$user){
                return response()->json([
                    'message' => 'User not found',
                ], 404);
            }
            if(!Hash::check($request->password,$user->password)){
                return response()->json([
                    'message' => 'Invalid Password, your login attempts are counted maybe it will be locked',
                ], 401);
            }
            if(!$user && !Hash::check($request->password,$user->password)){
                return response()->json([
                    'message' => 'Invalid credentials',
                ], 401);
            }
            $token = $user->createToken('auth-token')->plainTextToken;
            return response()->json([
                'message'=>'Sing In Successfully',
                'user'=>$user,
                'token'=>$token,
            ],200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Sign In Failed , try again',
                'error' => $e->getMessage(),
            ], 500);    
        }
    }
   
      public function signOut(Request $request){
        try{
            $request->user()->currentAccessToken()->delete();
            return response()->json([
               'message' => 'Sign Out Successfully',
               'user'=>$request->user(),
            ],200);
        }catch(Exception $e){
            return response()->json([
                'message' => 'Sign Out Failed , try again',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    public function register(Request $request){
        try {
            // Validate input
            $validated = $request->validate([
                'user_name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|string|min:6',
                'phone_number' => 'nullable|string|max:20',
                'profile_name' => 'nullable|array',
            ]);

            // Create user
            $user = User::create([
                'user_name' => $validated['user_name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'phone_number' => $validated['phone_number'] ?? null,
                'profile_name' => $validated['profile_name'] ?? null,
                'role_id' => 7, // Guest Customer role
                'hotel_id' => null, // No hotel assignment for guests
                'status' => 1, // Active status
            ]);

            // Create token
            $token = $user->createToken('auth-token')->plainTextToken;

            return response()->json([
                'message' => 'Registration successful',
                'user' => $user,
                'token' => $token,
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Registration failed, try again',
                'error' => $e->getMessage(),
                'trace' => config('app.debug') ? $e->getTraceAsString() : null,
            ], 500);
        }
    }

    // public function resetPassword(Request $request){
    //     try{
    //         $request->validate([
    //             'email' => 'required|email'
    //         ]);
    //         $user = User::where('email',$request->email)->first();
    //         if(!$user){
    //             return response()->json([
    //                 'message' => 'User not found',
    //             ], 404);
    //         };
    //        return $status =Password::sendResetLink($request->only('email'));
    //        if($status === Password::RESET_LINK_SENT){
    //         return response()->json([
    //             'message' => 'Reset Password Link Sent to the your email Successfully',
    //         ], 200);
    //        }
            
    //     }catch(Exception $e){
    //         return response()->json([
    //             'message' => 'Reset Password Failed , try again',
    //             'error' => $e->getMessage()
    //         ], 500);
    //     }
    // }


    public function forgotPassword(Request $request) {
    try {
        \Log::info('Forgot Password Request Received', ['all' => $request->all()]);

        $validator = \Validator::make($request->all(), [
            'email' => 'required|email'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $email = $request->email;
        $user = User::where('email', $email)->first();
        if (!$user) {
            return response()->json([
                'message' => 'User not found',
            ], 404);
        }

        $status = Password::sendResetLink(['email' => $email]);

        if ($status === Password::RESET_LINK_SENT) {
            return response()->json([
                'message' => 'Reset Password Link Sent to your email Successfully',
            ], 200);
        }

        return response()->json([
            'message' => __($status), 
        ], 400);
        
    } catch (Exception $e) {
        \Log::error('Forgot Password Exception: ' . $e->getMessage(), [
            'email' => $request->email,
            'trace' => $e->getTraceAsString()
        ]);
        return response()->json([
            'message' => 'Reset Password Failed, try again',
            'error' => $e->getMessage()
        ], 500);
    }
}

    public function resetPassword(Request $request)
    {
        try {
            $validator = \Validator::make($request->all(), [
                'token' => 'required',
                'email' => 'required|email',
                'password' => 'required|min:6|confirmed',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $status = Password::reset(
                $request->only('email', 'password', 'password_confirmation', 'token'),
                function ($user, $password) {
                    $user->forceFill([
                        'password' => Hash::make($password)
                    ])->setRememberToken(\Str::random(60));

                    $user->save();
                }
            );

            if ($status === Password::PASSWORD_RESET) {
                return response()->json([
                    'message' => 'Password has been reset successfully'
                ], 200);
            }

            return response()->json([
                'message' => __($status)
            ], 400);

        } catch (Exception $e) {
            \Log::error('Reset Password Exception: ' . $e->getMessage(), [
                'email' => $request->email,
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'message' => 'Password reset failed, try again',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
