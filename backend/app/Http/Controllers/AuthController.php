<?php

namespace App\Http\Controllers;

use App\Domain\Auth\JwtSession;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(private JwtSession $jwt) {}

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|max:72',
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create($data);
            $user->refresh();

            DB::table('categories')->insert([
                [
                    'user_id' => $user->id,
                    'name' => 'Жалақы',
                    'type' => 'income',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'user_id' => $user->id,
                    'name' => 'Азық-түлік',
                    'type' => 'expense',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);

            return $user;
        });

        return response()->json([
            'message' => 'Registration successful',
            'user' => $user,
            'role' => $user->roleName(),
            'token' => $this->token($request, $user),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            abort(401, 'Invalid email or password.');
        }

        return response()->json([
            'message' => 'Login successful',
            'user' => $user,
            'role' => $user->roleName(),
            'token' => $this->token($request, $user),
        ]);
    }

    private function token(Request $request, User $user): string
    {
        return $request->is('api/v1/*')
            ? $this->jwt->issue($user)
            : $user->createToken('finpilot')->plainTextToken;
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout successful',
        ]);
    }

    public function users(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $query = User::select('id', 'name', 'email', 'role_id')->orderBy('id');
        if ($request->is('api/v1/*')) {
            $data = $request->validate(['per_page' => 'sometimes|integer|min:1|max:100']);

            return response()->json($query->paginate($data['per_page'] ?? 20));
        }

        return response()->json($query->get());
    }
}
