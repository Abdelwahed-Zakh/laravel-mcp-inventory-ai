<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConversationMessage extends Model
{
    protected $fillable = ['conversation_id', 'role', 'content', 'tool_calls', 'tool_call_id'];

    protected function casts(): array
    {
        return ['tool_calls' => 'array'];
    }

    public function toLlmMessage(): array
    {
        $message = ['role' => $this->role, 'content' => $this->content];

        if ($this->tool_calls !== null) {
            $message['tool_calls'] = $this->tool_calls;
        }

        if ($this->tool_call_id !== null) {
            $message['tool_call_id'] = $this->tool_call_id;
        }

        return $message;
    }
}
