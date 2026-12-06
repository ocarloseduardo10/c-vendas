<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\LoginRequest;
use App\Http\Requests\V1\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Autenticação da loja Angular via token Sanctum (Bearer).
 *
 * O token é pessoal e expira em 30 dias. O painel administrativo usa
 * autenticação de SESSÃO no próprio backend (Filament) — separação total
 * entre cliente da loja e administrador.
 */
class AuthController extends Controller
{
    /** Cadastro de cliente. */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->string('name')->trim(),
            'email' => $request->string('email')->lower()->trim(),
            'password' => $request->string('password'), // cast hashed
            'phone' => $request->input('phone'),
        ]);

        $user->assignRole(User::ROLE_CUSTOMER);

        return response()->json([
            'token' => $user->createToken('store-token', ['*'], now()->addDays(30))->plainTextToken,
            'user' => $this->userData($user),
        ], 201);
    }

    /** Login do cliente. */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->string('email')->lower()->trim())->first();

        if (! $user || ! Hash::check($request->string('password'), $user->password)) {
            // Mensagem genérica: não revela se o e-mail existe.
            throw ValidationException::withMessages([
                'email' => 'E-mail ou senha inválidos.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => 'Sua conta está desativada. Fale com o suporte.',
            ]);
        }

        return response()->json([
            'token' => $user->createToken('store-token', ['*'], now()->addDays(30))->plainTextToken,
            'user' => $this->userData($user),
        ]);
    }

    /** Dados do usuário autenticado. */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->userData($request->user()),
        ]);
    }

    /** Encerra a sessão (revoga o token atual). */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sessão encerrada.']);
    }

    /**
     * Payload do usuário — sem senha. Inclui `is_admin` para a loja saber
     * se deve oferecer o atalho para o painel administrativo (Filament);
     * o papel interno em si não é exposto.
     *
     * @return array<string, mixed>
     */
    private function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'is_admin' => $user->hasRole(User::ROLE_ADMIN),
        ];
    }
}
