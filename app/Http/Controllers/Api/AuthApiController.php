<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AttendeeLoginRequest;
use App\Models\Attendee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthApiController extends Controller
{
    /**
     * B3a: Attendee login using lastname and registration_code.
     */
    public function login(AttendeeLoginRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $attendee = Attendee::where('lastname', $validated['lastname'])
            ->where('registration_code', $validated['registration_code'])
            ->first();

        if (!$attendee) {
            return response()->json(['message' => 'Invalid login'], 401);
        }

        $token = md5($attendee->username);
        $attendee->update(['login_token' => $token]);

        return response()->json([
            'firstname' => $attendee->firstname,
            'lastname' => $attendee->lastname,
            'username' => $attendee->username,
            'email' => $attendee->email,
            'token' => $token,
        ]);
    }

    /**
     * B3b: Attendee logout by invalidating the token.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = (string) ($request->query('token') ?? $request->input('token', ''));

        if ($token === '') {
            return response()->json(['message' => 'Invalid token'], 401);
        }

        $attendee = Attendee::where('login_token', $token)->first();

        if (!$attendee) {
            return response()->json(['message' => 'Invalid token'], 401);
        }

        $attendee->update(['login_token' => null]);

        return response()->json(['message' => 'Logout success']);
    }
}
