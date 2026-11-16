<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ChatTools;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ChatController extends Controller
{
    /** The model may ask for tools this many times, then we stop. */
    private const MAX_ROUNDS = 4;

    /**
     * POST /api/chat   (needs a token)
     * Send a message (and the earlier messages as "history") to OpenRouter and return the answer.
     * Nothing is saved: the client keeps the history and sends it again every time.
     *
     * The model can use read-only tools (ChatTools) to look at real hotels and reviews:
     * ask model -> it wants a tool -> we run it -> give the result back -> ask again.
     * Tool messages exist only inside this one request.
     */
    public function send(Request $request, ChatTools $tools)
    {
        $request->validate([
            'message' => 'required|string|max:2000',
            'history' => 'nullable|array|max:20',
            'history.*.role' => 'required|string|in:user,assistant',
            'history.*.content' => 'required|string|max:4000',
        ]);

        $messages = [['role' => 'system', 'content' => config('services.openrouter.system_prompt')]];

        foreach ($request->input('history', []) as $item) {
            $messages[] = ['role' => $item['role'], 'content' => $item['content']];
        }

        $messages[] = ['role' => 'user', 'content' => $request->input('message')];

        for ($round = 1; $round <= self::MAX_ROUNDS; $round++) {
            try {
                $response = $this->callModel($messages, $tools->definitions());
            } catch (Throwable $e) {
                Log::warning('Chat: OpenRouter is not reachable', ['error' => $e->getMessage()]);

                return response()->json(['message' => 'The chat service is not reachable. Try again later.'], 502);
            }

            $message = $response->json('choices.0.message');

            if ($response->failed() || ! is_array($message)) {
                return $this->fail('Chat: OpenRouter returned an error', $response);
            }

            $toolCalls = $message['tool_calls'] ?? [];

            // No tool wanted: this is the final answer.
            if (! is_array($toolCalls) || $toolCalls === []) {
                $reply = $message['content'] ?? null;

                if (! is_string($reply) || $reply === '') {
                    return $this->fail('Chat: OpenRouter returned an empty answer', $response);
                }

                return response()->json(['reply' => $reply]);
            }

            // Keep the assistant message (with its tool_calls), then one "tool" message per call.
            $messages[] = [
                'role' => 'assistant',
                'content' => $message['content'] ?? null,
                'tool_calls' => $toolCalls,
            ];

            foreach ($toolCalls as $call) {
                $result = $tools->run(
                    (string) ($call['function']['name'] ?? ''),
                    $this->decodeArguments($call['function']['arguments'] ?? null),
                );

                $messages[] = [
                    'role' => 'tool',
                    'tool_call_id' => (string) ($call['id'] ?? ''),
                    'content' => json_encode($result),
                ];
            }
        }

        Log::warning('Chat: the model kept asking for tools and never answered', ['rounds' => self::MAX_ROUNDS]);

        return response()->json(['message' => 'The chat service could not finish the answer. Try again later.'], 502);
    }

    private function callModel(array $messages, array $tools): Response
    {
        return Http::withToken(config('services.openrouter.key'))
            ->timeout(60)
            ->post(config('services.openrouter.url').'/chat/completions', [
                'model' => config('services.openrouter.model'),
                'messages' => $messages,
                'tools' => $tools,
            ]);
    }

    /** The model sends arguments as a JSON string. Bad JSON becomes an empty array. */
    private function decodeArguments(mixed $arguments): array
    {
        if (is_array($arguments)) {
            return $arguments;
        }

        if (! is_string($arguments) || $arguments === '') {
            return [];
        }

        $decoded = json_decode($arguments, true);

        return is_array($decoded) ? $decoded : [];
    }

    /** Log the problem (never the API key) and answer 502. */
    private function fail(string $logMessage, Response $response)
    {
        Log::warning($logMessage, [
            'status' => $response->status(),
            'body' => Str::limit($response->body(), 2000),
        ]);

        return response()->json(['message' => 'The chat service could not answer. Try again later.'], 502);
    }
}
