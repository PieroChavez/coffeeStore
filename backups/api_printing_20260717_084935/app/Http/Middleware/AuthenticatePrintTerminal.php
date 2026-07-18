<?php

namespace App\Http\Middleware;

use App\Models\PrintTerminal;
use App\Models\User;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticatePrintTerminal
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user instanceof User) {
            return $this->response(
                'Debes iniciar sesión para usar la terminal de impresión.',
                401,
            );
        }

        $plainToken = trim((string) (
            $request->header('X-Print-Terminal-Token')
            ?: $request->header('X-Printer-Token')
        ));

        if ($plainToken === '') {
            return $this->response(
                'Falta el token de la terminal de impresión.',
                401,
            );
        }

        $terminal = PrintTerminal::query()
            ->where('token_hash', PrintTerminal::hashToken($plainToken))
            ->where('is_active', true)
            ->first();

        if (!$terminal || !$terminal->matchesToken($plainToken)) {
            return $this->response(
                'El token de la terminal no es válido o está inactivo.',
                401,
            );
        }

        $isAssignedUser = $terminal->assigned_user_id === $user->id;
        $isPrintAdministrator = $user->can('printing.manage');

        if (!$isAssignedUser && !$isPrintAdministrator) {
            return $this->response(
                'Esta terminal está asignada a otro usuario.',
                403,
            );
        }

        $request->attributes->set('print_terminal', $terminal);

        if (
            !$terminal->last_seen_at
            || $terminal->last_seen_at->lt(now()->subSeconds(30))
        ) {
            $terminal->forceFill([
                'last_seen_at' => now(),
                'last_ip' => $request->ip(),
                'last_user_agent' => mb_substr(
                    (string) $request->userAgent(),
                    0,
                    500,
                ),
            ])->saveQuietly();
        }

        return $next($request);
    }

    private function response(string $message, int $status): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], $status);
    }
}
