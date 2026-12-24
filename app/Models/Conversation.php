<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Conversation extends Model
{
    /** Number of previous user turns sent to the LLM as memory. */
    private const MEMORY_TURNS = 5;

    protected $fillable = ['title'];

    public function messages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class);
    }

    /**
     * The last complete turns (including tool calls and results), in LLM message format.
     */
    public function history(): array
    {
        if (! $this->exists) {
            return [];
        }

        $startId = $this->messages()
            ->where('role', 'user')
            ->latest('id')
            ->limit(self::MEMORY_TURNS)
            ->pluck('id')
            ->min();

        if ($startId === null) {
            return [];
        }

        return $this->messages()
            ->where('id', '>=', $startId)
            ->orderBy('id')
            ->get()
            ->map(fn (ConversationMessage $message): array => $message->toLlmMessage())
            ->all();
    }

    /**
     * Persist a completed turn atomically, creating the conversation if needed.
     */
    public function saveTurn(array $messages): void
    {
        DB::transaction(function () use ($messages) {
            $this->save();
            $this->messages()->createMany($messages);
            $this->touch();
        });
    }
}
