<?php

namespace App\Http\Controllers;

use App\Ai\InventoryAgent;
use App\Models\Conversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class ChatController
{
    public function chat(Request $request, InventoryAgent $agent): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'conversation_id' => ['nullable', 'integer', 'exists:conversations,id'],
        ]);

        $startedAt = microtime(true);

        try {
            // A new conversation is only stored once its first turn succeeds.
            $conversation = isset($validated['conversation_id'])
                ? Conversation::findOrFail($validated['conversation_id'])
                : new Conversation(['title' => Str::limit($validated['message'], 60)]);

            $response = $agent->run($validated['message'], $conversation->history());

            if ($response->success) {
                $conversation->saveTurn($response->messages);
            }

            return response()->json([
                'success' => $response->success,
                'data' => [
                    'conversation_id' => $conversation->id,
                    'title' => $conversation->title,
                    ...$response->toArray(),
                    'execution_time_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                ],
            ], $response->success ? 200 : 502);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['success' => false, 'message' => 'Unable to process your request.'], 500);
        }
    }

    public function index(): JsonResponse
    {
        return response()->json(Conversation::query()->latest('updated_at')->paginate(20));
    }

    public function show(Conversation $conversation): JsonResponse
    {
        $messages = $conversation->messages()
            ->whereIn('role', ['user', 'assistant'])
            ->whereNotNull('content')
            ->where('content', '!=', '')
            ->orderBy('id')
            ->get(['id', 'role', 'content', 'created_at']);

        return response()->json([
            'id' => $conversation->id,
            'title' => $conversation->title,
            'messages' => $messages,
        ]);
    }

    public function destroy(Conversation $conversation): JsonResponse
    {
        $conversation->delete();

        return response()->json(['success' => true, 'message' => 'Conversation deleted.']);
    }
}
