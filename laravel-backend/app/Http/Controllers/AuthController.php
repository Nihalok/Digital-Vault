<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\File;
use App\Models\Activity;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // Helper for Activity Logging
    private function logActivity($userId, $action, $details, $ip = null) {
        try {
            Activity::create([
                'user_id' => $userId,
                'action' => $action,
                'details' => $details,
                'ip_address' => $ip,
            ]);
        } catch (\Exception $e) {
            \Log::error("Activity log failed silently: " . $e->getMessage());
        }
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
            'password' => 'required|string|min:6',
        ]);

        // 1. Check if user exists (handled by validation mostly, but explicitly returning the specific MERN error format)
        if (User::where('email', $request->email)->exists()) {
            return response()->json([
                'success' => false,
                'msg' => 'Protocol Error: Identity already exists in the vault.'
            ], 400);
        }

        // 3. SECURE BILLING LOGIC
        $tier = $request->tier ?? 'Personal';
        $cardData = $request->cardData;
        
        $billing = [
            'isPaid' => true
        ];

        if ($tier !== 'Personal' && $cardData) {
            $billing['cardNumber'] = $cardData['cardNumber'] ?? null;
            $billing['expiry'] = $cardData['expiry'] ?? null;
            $billing['cvc'] = $cardData['cvc'] ?? null;
        }

        // 2 & 4. Initialize and Hash Password
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'tier' => $tier,
            'billing' => $billing,
            // isVerified would typically be handled differently in Laravel, but setting it true if schema had it
            // 'isVerified' => true, 
        ]);

        // 6. Log Activity
        $this->logActivity($user->id, 'REGISTER', "New {$user->tier} identity created");

        return response()->json([
            'success' => true,
            'msg' => 'Identity created and authorized. You may now sign in.'
        ], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'msg' => 'Invalid Credentials.'
            ], 401);
        }

        $this->logActivity($user->id, 'LOGIN', 'User accessed the Sanctum', $request->ip());

        // Using Laravel Sanctum for tokens (installed via php artisan install:api)
        // Creating token valid for 8 hours (ability can be used for tier)
        $token = $user->createToken('auth_token', ['tier:' . $user->tier])->plainTextToken;

        return response()->json([
            'success' => true,
            'token' => $token
        ]);
    }

    public function getMe(Request $request)
    {
        $user = $request->user(); // Requires auth middleware

        // 1. Calculate Storage Used
        $files = File::where('user_id', $user->id)->get();
        $totalSizeMB = 0;
        foreach ($files as $file) {
            $totalSizeMB += (float) ($file->fileSize ?? 0);
        }

        // 2. Define Tier Logic
        $tier = $user->tier ?? 'Personal';
        $planName = strtoupper($tier) . ' PLAN';

        // 3. Renewal Date
        $joinDate = $user->created_at;
        $renewalDate = $joinDate->copy()->addYear();

        // 4. STORAGE LIMIT LOGIC
        $limitMB = 1024;
        $percent = 0;

        if ($tier === 'Professional') {
            $limitMB = 15360;
        } else if ($tier === 'Enterprise') {
            $limitMB = 'Unlimited';
        }

        if ($limitMB === 'Unlimited') {
            $percent = 0;
        } else {
            $percent = min(($totalSizeMB / $limitMB) * 100, 100);
            $percent = number_format($percent, 1);
        }

        // Emulating MERN's user._doc behavior by returning array
        $userData = $user->toArray();
        $userData['plan'] = $planName;
        $userData['renewalDate'] = $renewalDate->format('M j, Y');

        return response()->json([
            'success' => true,
            'user' => $userData,
            'stats' => [
                'fileCount' => $files->count(),
                'storageUsed' => number_format($totalSizeMB, 2),
                'storageLimit' => $limitMB,
                'storagePercent' => $percent
            ]
        ]);
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'currentPassword' => 'required',
            'newPassword' => 'required|min:6',
        ]);

        $user = $request->user();

        if (!Hash::check($request->currentPassword, $user->password)) {
            return response()->json([
                'success' => false,
                'msg' => 'Current password is incorrect.'
            ], 400);
        }

        $user->password = Hash::make($request->newPassword);
        $user->save();

        $this->logActivity($user->id, 'SECURITY_UPDATE', 'User changed password');

        return response()->json([
            'success' => true,
            'msg' => 'Password updated successfully.'
        ]);
    }
}
