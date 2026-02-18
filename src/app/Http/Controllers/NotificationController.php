<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Despacha um job de notificação para a fila Redis.
     *
     * Exemplo de body JSON:
     * {
     *   "id": "abc-123",
     *   "type": "email",
     *   "recipient": "user@example.com",
     *   "message": "Seu pedido foi confirmado!"
     * }
     */
    public function dispatch(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'id'        => ['required', 'string'],
            'type'      => ['required', 'string'],
            'recipient' => ['required', 'string'],
            'message'   => ['required', 'string'],
        ]);

        ProcessNotification::dispatch($payload);

        return response()->json([
            'status'  => 'queued',
            'message' => 'Notificação adicionada à fila com sucesso.',
            'payload' => $payload,
        ], 202);
    }
}
