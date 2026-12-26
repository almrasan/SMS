<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Always the signed-in user's own notifications. */
class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => $user->notifications()->limit(20)->get()->map(fn ($notification) => [
                'id' => $notification->id,
                ...$notification->data,
                'is_read' => $notification->read_at !== null,
                'created_at' => $notification->created_at,
            ]),
            'unread' => $user->unreadNotifications()->count(),
        ]);
    }

    /** Marks one as read, or all of them when no id is given. */
    public function read(Request $request): Response
    {
        $data = $request->validate(['id' => ['nullable', 'uuid']]);
        $request->user()->unreadNotifications()
            ->when($data['id'] ?? null, fn ($query, $id) => $query->where('id', $id))
            ->update(['read_at' => now()]);

        return response()->noContent();
    }
}
