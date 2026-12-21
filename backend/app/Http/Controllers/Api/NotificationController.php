<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $utilisateur = $request->user();
        $requete = $request->boolean('non_lues_seulement')
            ? $utilisateur->unreadNotifications()
            : $utilisateur->notifications();

        $notifications = $requete
            ->paginate(min($request->integer('par_page', 20), 100))
            ->withQueryString();

        return response()->json([
            'data' => $notifications->getCollection()->map(fn ($notification) => [
                'id' => $notification->id,
                'type' => class_basename($notification->type),
                'donnees' => $notification->data,
                'lue_le' => $notification->read_at?->toIso8601String(),
                'recue_le' => $notification->created_at?->toIso8601String(),
            ])->all(),
            'meta' => [
                'page_courante' => $notifications->currentPage(),
                'par_page' => $notifications->perPage(),
                'total' => $notifications->total(),
                'non_lues' => $utilisateur->unreadNotifications()->count(),
            ],
        ]);
    }

    public function lire(Request $request, string $notification): JsonResponse
    {
        $ligne = $request->user()->notifications()->findOrFail($notification);

        $ligne->markAsRead();

        return response()->json(['message' => 'Notification marquee comme lue.']);
    }

    public function toutLire(Request $request): JsonResponse
    {
        $nombre = $request->user()->unreadNotifications()->count();

        $request->user()->unreadNotifications->markAsRead();

        return response()->json([
            'message' => 'Toutes les alertes sont marquees comme lues.',
            'nombre' => $nombre,
        ]);
    }
}
