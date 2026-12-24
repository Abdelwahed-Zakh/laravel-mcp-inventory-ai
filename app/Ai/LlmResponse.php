<?php

namespace App\Ai;

final readonly class LlmResponse
{
    /**
     * @param  list<array{id: string, type: string, function: array{name: string, arguments: string}}>  $toolCalls
     * @param  array{prompt_tokens: int, completion_tokens: int, total_tokens: int}  $usage
     */
    public function __construct(
        public ?string $content,
        public array $toolCalls,
        public string $finishReason,
        public array $usage,
    ) {}

    /**
     * The assistant message in OpenAI format, ready to be sent back to the model.
     */
    public function message(): array
    {
        $message = ['role' => 'assistant', 'content' => $this->content];

        if ($this->toolCalls !== []) {
            $message['tool_calls'] = $this->toolCalls;
        }

        return $message;
    }
}
