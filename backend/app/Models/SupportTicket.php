<?php

namespace App\Models;

use App\Services\Notifier;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

#[Fillable(['user_id', 'subject', 'category', 'status'])]
class SupportTicket extends Model
{
    public const CATEGORIES = ['account', 'registration', 'classes', 'results', 'other'];

    public const STATUSES = ['open', 'in-progress', 'closed'];

    protected $attributes = ['status' => 'open'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportTicketMessage::class);
    }

    /** A reply to a closed ticket opens it again. */
    public function reply(User $author, string $body): void
    {
        DB::transaction(function () use ($author, $body) {
            $ticket = self::lockForUpdate()->findOrFail($this->id);
            $ticket->messages()->create(['user_id' => $author->id, 'body' => $body]);
            // Always saved, so lists sorted by updated_at show the latest activity first.
            $ticket->forceFill([
                'status' => $ticket->status === 'closed' ? 'open' : $ticket->status,
                'updated_at' => now(),
            ])->save();

            if ($author->is($ticket->user)) {
                Notifier::staff('manage-tickets', $author, "New reply: {$ticket->subject}", "/admin/tickets/{$ticket->id}");
            } else {
                $portal = $ticket->user->can('access-lecturer-portal') ? 'lecturer' : 'student';
                Notifier::user($ticket->user, "Support answered: {$ticket->subject}", "/$portal/support/{$ticket->id}");
            }
        });
        $this->refresh();
    }

    /**
     * The ticket and its conversation, oldest message first.
     *
     * @return array<string, mixed>
     */
    public function conversation(): array
    {
        $this->load('user:id,name,email', 'messages.user:id,name');

        return [
            ...$this->only('id', 'subject', 'category', 'status', 'created_at'),
            'requester' => $this->user->only('name', 'email'),
            'messages' => $this->messages->sortBy('id')->values()->map(fn (SupportTicketMessage $message) => [
                ...$message->only('id', 'body', 'created_at'),
                'author' => $message->user->name,
                'from_requester' => $message->user_id === $this->user_id,
            ]),
        ];
    }
}
