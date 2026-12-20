<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ChatController extends Controller
{
    /**
     * Free-only OpenRouter model chain, tried in order until one replies.
     * Every ID was verified against https://openrouter.ai/api/v1/models
     * (pricing prompt/completion = 0) on 2026-12-20. Free models get
     * retired without notice, so a single hardcoded model breaks chat;
     * the last entry is OpenRouter's own free-model router.
     *
     * @var string[]
     */
    private array $freeModels = [
        'google/gemma-4-31b-it:free',
        'z-ai/glm-5.3:free',
        'nvidia/nemotron-3.5-lightning:free',
        'openrouter/free',
    ];

    public function handleChat(Request $request): string
    {
        $request->validate([
            'content' => ['required', 'string', 'max:4000'],
        ]);

        // Key comes from the server environment only, never from code.
        // OPENAI_API_KEY is accepted as a fallback name because earlier
        // Render services for this project stored the OpenRouter key
        // under that name. Both names are tried (trimmed of stray
        // whitespace/quotes from dashboard pasting) in case only one
        // of them holds a currently valid OpenRouter key.
        $apiKeys = [];
        foreach ([env('OPENROUTER_API_KEY'), env('OPENAI_API_KEY')] as $candidate) {
            if (is_string($candidate)) {
                $candidate = trim($candidate, " \t\n\r\"'");
                if ($candidate !== '' && !in_array($candidate, $apiKeys, true)) {
                    $apiKeys[] = $candidate;
                }
            }
        }
        if (!$apiKeys) {
            Log::warning('Chat unavailable: no OpenRouter API key in server environment.');
            return 'Chat is not configured yet: the OpenRouter API key is missing on the server.';
        }

        $models = $this->freeModels;
        $configuredModel = env('OPENROUTER_MODEL');
        // Only honour an override that is still a free model.
        if ($configuredModel && (str_ends_with($configuredModel, ':free') || $configuredModel === 'openrouter/free')) {
            array_unshift($models, $configuredModel);
            $models = array_values(array_unique($models));
        }

        $lastStatus = null;
        foreach ($apiKeys as $apiKey) {
        foreach ($models as $model) {
            try {
                $response = Http::withHeaders([
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $apiKey,
                    'HTTP-Referer' => 'https://chat-gpt-laravel.onrender.com/',
                    'X-Title' => 'Chat-GPT-laravel',
                ])->timeout(30)->post('https://openrouter.ai/api/v1/chat/completions', [
                    'model' => $model,
                    'messages' => [
                        [
                            'role' => 'user',
                            'content' => $request->input('content', 'What is the meaning of life?'),
                        ],
                    ],
                    'temperature' => 0,
                    'max_tokens' => 2048,
                ]);

                $content = $response->json('choices.0.message.content');
                if ($response->successful() && is_string($content) && trim($content) !== '') {
                    return $content;
                }

                // Log the upstream status/error (never the key) so a
                // retired model or bad key is diagnosable from logs
                // instead of failing silently.
                $lastStatus = $response->status();
                Log::warning('OpenRouter model did not reply, trying next free model.', [
                    'model' => $model,
                    'status' => $lastStatus,
                    'error' => $response->json('error.message'),
                ]);
                if ($lastStatus === 401 || $lastStatus === 403) {
                    // This key is rejected; other models will fail too.
                    break;
                }
            } catch (Throwable $e) {
                Log::warning('OpenRouter request failed, trying next free model.', [
                    'model' => $model,
                    'error' => $e->getMessage(),
                ]);
            }
        }
        }

        if ($lastStatus === 401 || $lastStatus === 403) {
            return 'Chat is not working: OpenRouter rejected the server API key (status ' . $lastStatus . '). The key on Render needs checking.';
        }

        return 'Sorry, the AI model is unavailable right now. Please try again in a moment.'
            . ($lastStatus ? ' (OpenRouter status: ' . $lastStatus . ')' : '');
    }
}
