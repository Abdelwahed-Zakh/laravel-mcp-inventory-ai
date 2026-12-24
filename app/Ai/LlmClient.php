<?php

namespace App\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Minimal client for an OpenAI-compatible chat completions API (LM Studio).
 */
final class LlmClient
{
    public function chat(array $messages, array $tools = [], string $toolChoice = 'auto'): LlmResponse
    {
        $payload = [
            'model' => config('ai.llm.model'),
            'messages' => $messages,
            'temperature' => config('ai.llm.temperature'),
            'max_tokens' => config('ai.llm.max_tokens'),
            'stream' => false,
        ];

        if ($tools !== []) {
            $payload['tools'] = $tools;
            $payload['tool_choice'] = $toolChoice;
        }

        $request = Http::baseUrl(config('ai.llm.base_url'))
            ->acceptJson()
            ->timeout(config('ai.llm.timeout'))
            ->connectTimeout(config('ai.llm.connect_timeout'));

        if (filled(config('ai.llm.api_key'))) {
            $request->withToken(config('ai.llm.api_key'));
        }

        try {
            $response = $request->post('chat/completions', $payload);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Unable to connect to the LLM server.', 0, $e);
        }

        if (! $response->successful()) {
            throw new RuntimeException('LLM request failed with status '.$response->status(), $response->status());
        }

        $data = $response->json();

        return $this->parse(is_array($data) ? $data : []);
    }

    private function parse(array $data): LlmResponse
    {
        $choice = $data['choices'][0] ?? null;
        $message = $choice['message'] ?? null;

        if (! is_array($message)) {
            throw new RuntimeException('Invalid LLM response: missing message.');
        }

        $content = $message['content'] ?? null;
        $toolCalls = $message['tool_calls'] ?? [];
        $finishReason = $choice['finish_reason'] ?? null;

        if (($content !== null && ! is_string($content)) || ! is_array($toolCalls) || ! array_is_list($toolCalls) || ! is_string($finishReason)) {
            throw new RuntimeException('Invalid LLM response: unexpected message format.');
        }

        if ($content === null && $toolCalls === []) {
            throw new RuntimeException('Invalid LLM response: empty message.');
        }

        if ($finishReason === 'tool_calls' && $toolCalls === []) {
            throw new RuntimeException('Invalid LLM response: missing tool calls.');
        }

        $usage = $data['usage'] ?? [];

        return new LlmResponse(
            content: $content,
            toolCalls: $this->parseToolCalls($toolCalls),
            finishReason: $finishReason,
            usage: [
                'prompt_tokens' => (int) ($usage['prompt_tokens'] ?? 0),
                'completion_tokens' => (int) ($usage['completion_tokens'] ?? 0),
                'total_tokens' => (int) ($usage['total_tokens'] ?? 0),
            ],
        );
    }

    /**
     * Validate tool calls and keep only the fields of the OpenAI format.
     */
    private function parseToolCalls(array $toolCalls): array
    {
        $parsed = [];

        foreach ($toolCalls as $call) {
            $id = $call['id'] ?? null;
            $name = $call['function']['name'] ?? null;
            $arguments = $call['function']['arguments'] ?? null;

            if (
                ($call['type'] ?? null) !== 'function'
                || ! is_string($id) || trim($id) === ''
                || ! is_string($name) || trim($name) === ''
                || ! is_string($arguments)
            ) {
                throw new RuntimeException('Invalid LLM response: invalid tool call.');
            }

            if (isset($parsed[$id])) {
                throw new RuntimeException('Invalid LLM response: duplicate tool call ID.');
            }

            $parsed[$id] = [
                'id' => $id,
                'type' => 'function',
                'function' => ['name' => $name, 'arguments' => $arguments],
            ];
        }

        return array_values($parsed);
    }
}
