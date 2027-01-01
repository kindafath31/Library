<?php

namespace App\Http\Controllers\Api;
use App\Mail\OtpMail;
use Illuminate\Support\Facades\Mail;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
   
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
    'name' => 'required|string|max:255',
    'phone' => 'required|string|unique:users,phone',
    'email' => 'required|email|unique:users,email',
    'password' => 'required|string|min:8|confirmed' ,
]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }
       
        $user = User::create([
            'name' => $request->name,
            'phone' => $request->phone, 
            'password' => Hash::make($request->password),
            'role' => 'borrower',
            'email'=>$request->email,
        ]);

        $code = (string) random_int(100000, 999999);

$user->otp_code = Hash::make($code);
$user->otp_expires_at = now()->addMinutes(5);
$user->is_verified = false;
$user->save();

Mail::to($user->email)->send(new OtpMail($code));

return response()->json([
    'message' => 'Verification code sent to your email',
    'user' => [
        'id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'phone' => $user->phone,
        'role' => $user->role,
    ],
], 201);
    }
    public function verifyOtp(Request $request)
{
    $request->validate([
        'email' => 'required|email',
        'otp' => 'required|string|size:6',
    ]);

    $user = User::where('email', $request->email)->first();

    if (!$user || !$user->otp_code) {
        return response()->json([
            'message' => 'Invalid verification request'
        ], 422);
    }

    if (!$user->otp_expires_at || now()->greaterThan($user->otp_expires_at)) {
        return response()->json([
            'message' => 'Verification code expired'
        ], 422);
    }

    if (!Hash::check($request->otp, $user->otp_code)) {
        return response()->json([
            'message' => 'Invalid verification code'
        ], 422);
    }

    $user->is_verified = true;
    $user->otp_code = null;
    $user->otp_expires_at = null;
    $user->save();

    $token = $user->createToken('library-app')->plainTextToken;

    return response()->json([
        'message' => 'Email verified successfully',
        'user' => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
        ],
        'token' => $token,
    ]);
}

    
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::where('phone', $request->phone)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Phone number or password is incorrect'
            ], 401);
        }
        if (!$user->is_verified && $user->otp_code !== null) {
    return response()->json([
        'message' => 'Please verify your email first'
    ], 403);
}

        $token = $user->createToken('library-app')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'user' => $user,
            'token' => $token,
        ]);
    }

   
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout successful'
        ]);
    }
}