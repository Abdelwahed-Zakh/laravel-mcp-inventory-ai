<?php

namespace App\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use JsonException;
use RuntimeException;
use stdClass;

/**
 * MCP client using the Streamable HTTP transport (JSON-RPC 2.0 over HTTP, JSON or SSE responses).
 */
final class McpClient
{
    private const SUPPORTED_VERSIONS = ['2025-11-25', '2025-06-18', '2025-03-26'];

    private int $requestId = 0;

    private ?string $sessionId = null;

    private ?string $protocolVersion = null;

    private bool $initialized = false;

    public function initialize(): void
    {
        if ($this->initialized) {
            return;
        }

        $requestedVersion = config('ai.mcp.protocol_version');

        if (! in_array($requestedVersion, self::SUPPORTED_VERSIONS, true)) {
            throw new RuntimeException('Configured MCP protocol version is not supported.');
        }

        try {
            $result = $this->rpc('initialize', [
                'protocolVersion' => $requestedVersion,
                'capabilities' => new stdClass,
                'clientInfo' => ['name' => 'inventory-ai-host', 'version' => '1.0.0'],
            ]);

            $version = $result->protocolVersion ?? null;

            if (! in_array($version, self::SUPPORTED_VERSIONS, true)) {
                throw new RuntimeException('Unsupported MCP protocol version: '.($version ?? 'unknown'));
            }

            if (
                ! is_object($result->serverInfo ?? null)
                || ! is_object($result->capabilities ?? null)
                || ! property_exists($result->capabilities, 'tools')
            ) {
                throw new RuntimeException('Invalid MCP initialization response or tools not supported.');
            }

            $this->protocolVersion = $version;
            $this->notify('notifications/initialized');
            $this->initialized = true;
        } catch (\Throwable $e) {
            $this->reset();

            throw $e;
        }
    }

    /**
     * @return list<stdClass> Tool definitions with name, description and inputSchema.
     */
    public function listTools(): array
    {
        $this->ensureInitialized();

        $tools = [];
        $cursor = null;
        $seenCursors = [];

        do {
            $result = $this->rpc('tools/list', $cursor === null ? [] : ['cursor' => $cursor]);

            if (! is_array($result->tools ?? null)) {
                throw new RuntimeException('Invalid MCP tools list.');
            }

            foreach ($result->tools as $tool) {
                if (! is_string($tool->name ?? null) || ! is_object($tool->inputSchema ?? null)) {
                    throw new RuntimeException('Invalid MCP tool definition.');
                }

                $tools[] = $tool;
            }

            $cursor = $result->nextCursor ?? null;

            if ($cursor !== null) {
                if (! is_string($cursor) || $cursor === '' || in_array($cursor, $seenCursors, true)) {
                    throw new RuntimeException('Invalid MCP pagination cursor.');
                }

                $seenCursors[] = $cursor;
            }
        } while ($cursor !== null);

        return $tools;
    }

    /**
     * @return array{is_error: bool, text: string}
     */
    public function callTool(string $name, object $arguments): array
    {
        $this->ensureInitialized();

        $result = $this->rpc('tools/call', ['name' => $name, 'arguments' => $arguments]);

        $content = $result->content ?? null;
        $isError = $result->isError ?? false;

        if (! is_array($content) || ! is_bool($isError)) {
            throw new RuntimeException('Invalid MCP tool result.');
        }

        $texts = [];

        foreach ($content as $item) {
            if (($item->type ?? null) === 'text' && is_string($item->text ?? null)) {
                $texts[] = $item->text;
            }
        }

        return ['is_error' => $isError, 'text' => implode("\n", $texts)];
    }

    /**
     * Terminate the session. Servers may answer 404/405 when sessions cannot be deleted.
     */
    public function close(): void
    {
        try {
            if ($this->sessionId !== null) {
                $status = $this->request()->delete(config('ai.mcp.url'))->status();

                if (! in_array($status, [404, 405], true) && ($status < 200 || $status >= 300)) {
                    throw new RuntimeException('MCP session termination failed with status '.$status);
                }
            }
        } catch (ConnectionException $e) {
            throw new RuntimeException('Unable to close MCP session.', 0, $e);
        } finally {
            $this->reset();
        }
    }

    private function ensureInitialized(): void
    {
        if (! $this->initialized) {
            $this->initialize();
        }
    }

    private function reset(): void
    {
        $this->initialized = false;
        $this->sessionId = null;
        $this->protocolVersion = null;
    }

    private function request(): PendingRequest
    {
        $request = Http::withHeaders(array_filter([
            'Accept' => 'application/json, text/event-stream',
            'MCP-Protocol-Version' => $this->protocolVersion,
            'Mcp-Session-Id' => $this->sessionId,
        ]))
            ->timeout(config('ai.mcp.timeout'))
            ->connectTimeout(config('ai.mcp.connect_timeout'))
            ->withOptions(['allow_redirects' => false]);

        if (filled(config('ai.mcp.api_token'))) {
            $request->withToken(config('ai.mcp.api_token'));
        }

        return $request;
    }

    private function send(array $payload): Response
    {
        try {
            $response = $this->request()->post(config('ai.mcp.url'), $payload);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Unable to connect to MCP server.', 0, $e);
        }

        if ($response->status() === 404 && $this->sessionId !== null) {
            $this->reset();

            throw new RuntimeException('MCP session expired. Initialize again.', 404);
        }

        if (! $response->successful()) {
            throw new RuntimeException('MCP request failed with status '.$response->status(), $response->status());
        }

        return $response;
    }

    private function notify(string $method): void
    {
        $response = $this->send(['jsonrpc' => '2.0', 'method' => $method]);

        if ($response->status() !== 202 || trim($response->body()) !== '') {
            throw new RuntimeException('Unexpected MCP notification response.');
        }
    }

    private function rpc(string $method, array $params = []): object
    {
        $id = ++$this->requestId;

        $response = $this->send([
            'jsonrpc' => '2.0',
            'id' => $id,
            'method' => $method,
            'params' => (object) $params,
        ]);

        $message = $this->decodeResponse($response, $id);

        if (($message->jsonrpc ?? null) !== '2.0' || ($message->id ?? null) !== $id) {
            throw new RuntimeException('Invalid JSON-RPC response.');
        }

        $hasResult = property_exists($message, 'result');

        if ($hasResult === property_exists($message, 'error')) {
            throw new RuntimeException('Invalid JSON-RPC result/error envelope.');
        }

        if (! $hasResult) {
            $error = $message->error;

            if (! is_int($error->code ?? null) || ! is_string($error->message ?? null)) {
                throw new RuntimeException('Invalid JSON-RPC error format.');
            }

            throw new RuntimeException($error->message, $error->code);
        }

        if (! is_object($message->result)) {
            throw new RuntimeException('Invalid JSON-RPC result.');
        }

        if ($method === 'initialize') {
            $this->sessionId = $response->header('Mcp-Session-Id') ?: null;
        }

        return $message->result;
    }

    private function decodeResponse(Response $response, int $expectedId): object
    {
        $contentType = strtolower($response->header('Content-Type'));

        if (str_contains($contentType, 'application/json')) {
            return $this->decodeJson($response->body());
        }

        if (! str_contains($contentType, 'text/event-stream')) {
            throw new RuntimeException('Unsupported MCP response content type.');
        }

        // Find the SSE event carrying the response to our request.
        $body = str_replace(["\r\n", "\r"], "\n", $response->body());

        foreach (explode("\n\n", $body) as $event) {
            $data = [];

            foreach (explode("\n", $event) as $line) {
                if (str_starts_with($line, 'data:')) {
                    $data[] = preg_replace('/^data: ?/', '', $line);
                }
            }

            if (implode("\n", $data) === '') {
                continue;
            }

            $message = $this->decodeJson(implode("\n", $data));

            if (($message->id ?? null) === $expectedId
                && (property_exists($message, 'result') || property_exists($message, 'error'))) {
                return $message;
            }
        }

        throw new RuntimeException('Matching JSON-RPC response not found in SSE stream.');
    }

    private function decodeJson(string $json): object
    {
        try {
            $data = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('Invalid JSON received from MCP server.', 0, $e);
        }

        if (! is_object($data)) {
            throw new RuntimeException('Invalid JSON-RPC response format.');
        }

        return $data;
    }
}
