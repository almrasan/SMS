<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SupportTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(SupportTicket::STATUSES)],
            'per_page' => ['integer', 'between:1,100'],
        ]);
        $term = '%'.addcslashes($request->string('search'), '%_\\').'%';

        return JsonResource::collection(
            SupportTicket::with('user:id,name,email')
                ->where(fn ($query) => $query->where('subject', 'like', $term)->orWhereRelation('user', 'name', 'like', $term))
                ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
                ->latest('updated_at')->latest('id')->paginate($request->integer('per_page', 15)),
        );
    }

    public function show(SupportTicket $ticket): JsonResponse
    {
        return response()->json(['data' => $ticket->conversation()]);
    }

    public function reply(Request $request, SupportTicket $ticket): JsonResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']], attributes: ['body' => 'message']);
        $ticket->reply($request->user(), $data['body']);

        return response()->json(['data' => $ticket->conversation()], 201);
    }

    public function status(Request $request, SupportTicket $ticket): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(SupportTicket::STATUSES)]]);

        DB::transaction(function () use ($request, $ticket, $data) {
            $ticket->update($data);
            if ($ticket->wasChanged('status')) {
                AuditLog::record('support_ticket.status_changed', $request->user(), $ticket, $data);
            }
        });

        return response()->json(['data' => $ticket->conversation()]);
    }
}
