<?php

return [

    // OpenAI-compatible chat completions API (LM Studio by default).
    'llm' => [
        'base_url' => env('LLM_BASE_URL', 'http://127.0.0.1:1234/v1'),
        'model' => env('LLM_MODEL', 'qwen2.5-3b-instruct'),
        'api_key' => env('LLM_API_KEY'),
        'temperature' => (float) env('LLM_TEMPERATURE', 0.1),
        'max_tokens' => (int) env('LLM_MAX_TOKENS', 2048),
        'timeout' => (int) env('LLM_TIMEOUT', 120),
        'connect_timeout' => (int) env('LLM_CONNECT_TIMEOUT', 5),
    ],

    // MCP server reached over Streamable HTTP (this application's /mcp/inventory endpoint).
    'mcp' => [
        'url' => env('MCP_SERVER_URL', rtrim((string) env('APP_URL', 'http://localhost'), '/').'/mcp/inventory'),
        'protocol_version' => env('MCP_PROTOCOL_VERSION', '2025-11-25'),
        'api_token' => env('MCP_API_TOKEN'),
        'timeout' => (int) env('MCP_TIMEOUT', 30),
        'connect_timeout' => (int) env('MCP_CONNECT_TIMEOUT', 5),
    ],

];
