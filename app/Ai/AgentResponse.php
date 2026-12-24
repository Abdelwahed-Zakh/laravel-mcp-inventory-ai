<?php

namespace App\Ai;

final readonly class AgentResponse
{
    /**
     * @param  array{prompt_tokens: int, completion_tokens: int, total_tokens: int}  $usage
     * @param  list<array{id: string, tool: string, success: bool, arguments: string}>  $toolExecutions
     * @param  list<array>  $messages  Messages of this turn (user, assistant and tool), to be persisted.
     */
    public function __construct(
        public string $content,
        public bool $success,
        public int $iterations,
        public array $usage,
        public array $toolExecutions,
        public array $messages,
        public array $artifacts = [],
    ) {}

    public function toArray(): array
    {
        return [
            'content' => $this->content,
            'success' => $this->success,
            'iterations' => $this->iterations,
            'usage' => $this->usage,
            'tool_executions' => $this->toolExecutions,
            'artifacts' => $this->artifacts,
        ];
    }
}
