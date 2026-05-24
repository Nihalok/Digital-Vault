<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Subscriber;

class SubscriberController extends Controller
{
    public function subscribe(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        try {
            $existingSubscriber = Subscriber::where('email', $request->email)->first();
            if ($existingSubscriber) {
                return response()->json([
                    'success' => false,
                    'message' => 'This email is already subscribed.'
                ], 409);
            }

            Subscriber::create([
                'email' => $request->email,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Successfully subscribed to updates!'
            ], 201);
        } catch (\Exception $e) {
            \Log::error('Subscription error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Server error. Please try again later.'
            ], 500);
        }
    }
}
