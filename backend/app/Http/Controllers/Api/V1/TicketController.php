<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Services\Notifier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * For students and lecturers. Only their own tickets; any other ticket returns 404.
 */
class TicketController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->tickets($request)->latest('updated_at')->latest('id')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(SupportTicket::CATEGORIES)],
            'body' => ['required', 'string', 'max:5000'],
        ], attributes: ['body' => 'message']);

        $ticket = DB::transaction(function () use ($request, $data) {
            $ticket = SupportTicket::create(['user_id' => $request->user()->id, 'subject' => $data['subject'], 'category' => $data['category']]);
            $ticket->messages()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
            Notifier::staff('manage-tickets', $request->user(), "New ticket: {$ticket->subject}", "/admin/tickets/{$ticket->id}");

            return $ticket;
        });

        return response()->json(['data' => $ticket->conversation()], 201);
    }

    public function show(Request $request, int $ticket): JsonResponse
    {
        return response()->json(['data' => $this->tickets($request)->findOrFail($ticket)->conversation()]);
    }

    public function reply(Request $request, int $ticket): JsonResponse
    {
        $ticket = $this->tickets($request)->findOrFail($ticket);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']], attributes: ['body' => 'message']);
        $ticket->reply($request->user(), $data['body']);

        return response()->json(['data' => $ticket->conversation()], 201);
    }

    private function tickets(Request $request): Builder
    {
        return SupportTicket::where('user_id', $request->user()->id);
    }
}
