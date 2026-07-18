<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Iniciar sesión y generar un token Sanctum.
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'login' => [
                'required',
                'string',
                'max:255',
            ],
            'password' => [
                'required',
                'string',
                'max:255',
            ],
            'device_name' => [
                'nullable',
                'string',
                'max:100',
            ],
        ]);

        $login = trim($data['login']);

        $user = User::query()
            ->where(function ($query) use ($login): void {
                $query
                    ->where('email', $login)
                    ->orWhere('username', $login);
            })
            ->first();

        if (
            !$user ||
            !Hash::check($data['password'], $user->password)
        ) {
            throw ValidationException::withMessages([
                'login' => [
                    'Las credenciales ingresadas no son correctas.',
                ],
            ]);
        }

        if (!$user->is_active) {
            throw ValidationException::withMessages([
                'login' => [
                    'Tu cuenta se encuentra desactivada. Comunícate con el administrador.',
                ],
            ]);
        }

        $deviceName = trim(
            $data['device_name'] ?? 'dispositivo-desconocido',
        );

        /*
         * Eliminamos el token anterior del mismo dispositivo para evitar
         * acumular sesiones duplicadas cada vez que el usuario inicia sesión.
         */
        $user->tokens()
            ->where('name', $deviceName)
            ->delete();

        $token = $user
            ->createToken($deviceName, ['*'])
            ->plainTextToken;

        $user->forceFill([
            'last_login_at' => now(),
        ])->save();

        $user->loadMissing('roles', 'permissions');

        return response()->json([
            'success' => true,
            'message' => 'Inicio de sesión correcto.',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => $this->userData($user),
            ],
        ]);
    }

    /**
     * Obtener el usuario autenticado.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->loadMissing('roles', 'permissions');

        return response()->json([
            'success' => true,
            'message' => 'Usuario autenticado obtenido correctamente.',
            'data' => [
                'user' => $this->userData($user),
            ],
        ]);
    }

    /**
     * Cerrar únicamente la sesión actual.
     */
    public function logout(Request $request): JsonResponse
    {
        $currentToken = $request->user()?->currentAccessToken();

        if ($currentToken) {
            $currentToken->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    /**
     * Cerrar todas las sesiones del usuario.
     */
    public function logoutAll(Request $request): JsonResponse
    {
        $request->user()?->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Todas las sesiones fueron cerradas correctamente.',
        ]);
    }

    /**
     * Estructura pública del usuario autenticado.
     *
     * @return array<string, mixed>
     */
    private function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'is_active' => $user->is_active,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'roles' => $user->getRoleNames()->values()->all(),
            'permissions' => $user
                ->getAllPermissions()
                ->pluck('name')
                ->sort()
                ->values()
                ->all(),
        ];
    }
}