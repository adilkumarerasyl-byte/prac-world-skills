<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuthApiController extends Controller
{
    /**
     * B3a: Attendee login using lastname and registration_code.
     */
    public function login(Request $request): JsonResponse
    {
        $lastname = (string) $request->input('lastname', '');
        $registrationCode = (string) $request->input('registration_code', '');

        if ($lastname === '' || $registrationCode === '') {
            return response()->json(['message' => 'Invalid login'], 401);
        }

        $attendee = DB::table('attendees')
            ->where('lastname', $lastname)
            ->where('registration_code', $registrationCode)
            ->first();

        if (!$attendee) {
            return response()->json(['message' => 'Invalid login'], 401);
        }

        $token = md5($attendee->username);

        DB::table('attendees')
            ->where('id', $attendee->id)
            ->update(['login_token' => $token]);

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

        $attendee = DB::table('attendees')
            ->where('login_token', $token)
            ->first();

        if (!$attendee) {
            return response()->json(['message' => 'Invalid token'], 401);
        }

        DB::table('attendees')
            ->where('id', $attendee->id)
            ->update(['login_token' => null]);

        return response()->json(['message' => 'Logout success']);
    }
}
