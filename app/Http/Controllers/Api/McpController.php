<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Throwable;

// Read-only MCP server (JSON-RPC tools/list + tools/call).
// Counts only — never returns user emails, chat contents, or API keys.
class McpController extends Controller
{
    private array $tools = [
        ['name' => 'get_status', 'description' => 'App status: Laravel/PHP versions and database table presence.', 'inputSchema' => ['type' => 'object', 'properties' => new \stdClass()]],
        ['name' => 'get_info', 'description' => 'About this app: name, description, features, tech stack.', 'inputSchema' => ['type' => 'object', 'properties' => new \stdClass()]],
        ['name' => 'get_stats', 'description' => 'Counts only: registered users. No user data.', 'inputSchema' => ['type' => 'object', 'properties' => new \stdClass()]],
    ];

    public function handle(Request $request): JsonResponse
    {
        $id = $request->input('id', 1);
        $method = $request->input('method');

        if ($method === 'tools/list') {
            return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'result' => ['tools' => $this->tools]]);
        }

        if ($method === 'tools/call') {
            $name = $request->input('params.name');
            try {
                $data = $this->callTool($name);
            } catch (Throwable $e) {
                return $this->rpcError($id, -32000, 'Tool failed');
            }
            if ($data === null) {
                return $this->rpcError($id, -32601, 'Unknown tool: ' . $name);
            }
            return response()->json([
                'jsonrpc' => '2.0',
                'id' => $id,
                'result' => ['content' => [['type' => 'text', 'text' => json_encode($data, JSON_PRETTY_PRINT)]]],
            ]);
        }

        return $this->rpcError($id, -32601, 'Method not found: ' . $method);
    }

    private function callTool(?string $name): ?array
    {
        if ($name === 'get_status') {
            return [
                'app' => 'Chat-Gpt-laravel',
                'ok' => true,
                'laravelVersion' => app()->version(),
                'phpVersion' => PHP_VERSION,
                'usersTable' => Schema::hasTable('users'),
            ];
        }
        if ($name === 'get_info') {
            return [
                'app' => 'Chat GPT Laravel',
                'description' => 'Chat with an LLM (via OpenRouter) from a Laravel web app.',
                'features' => ['AI chat interface', 'OpenRouter LLM backend'],
                'stack' => ['Laravel', 'PHP', 'Blade', 'OpenRouter API'],
            ];
        }
        if ($name === 'get_stats') {
            return [
                'app' => 'Chat-Gpt-laravel',
                'users' => Schema::hasTable('users') ? User::count() : 0,
            ];
        }
        return null;
    }

    private function rpcError($id, int $code, string $message): JsonResponse
    {
        return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]]);
    }
}
