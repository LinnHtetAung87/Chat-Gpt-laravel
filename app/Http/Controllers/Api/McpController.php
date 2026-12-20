<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Throwable;

// Read-only MCP server (JSON-RPC tools/list + tools/call).
// Counts only — never returns user emails, chat contents, or API keys.
class McpController extends Controller
{
    private function tools(): array
    {
        $schema = ['type' => 'object', 'properties' => new \stdClass()];
        return [
            ['name' => 'get_status', 'description' => 'App status: Laravel/PHP versions and database table presence.', 'inputSchema' => $schema],
            ['name' => 'get_info', 'description' => 'About this app: name, description, features, tech stack.', 'inputSchema' => $schema],
            ['name' => 'get_stats', 'description' => 'Counts only: registered users. No user data.', 'inputSchema' => $schema],
            ['name' => 'get_config_info', 'description' => 'Non-secret app config: name, environment, debug flag, timezone, locale. No keys or secrets.', 'inputSchema' => $schema],
            ['name' => 'get_routes_count', 'description' => 'Count of registered routes, total and grouped by HTTP method (HEAD counted where Laravel registers it alongside GET).', 'inputSchema' => $schema],
        ];
    }

    public function handle(Request $request): JsonResponse
    {
        $id = $request->input('id', 1);
        $method = $request->input('method');

        if ($method === 'tools/list') {
            return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'result' => ['tools' => $this->tools()]]);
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
            // Status must report a broken database, not fail because of it:
            // Schema::hasTable() throws when no DB is reachable, which made
            // this tool return "Tool failed" instead of a status report.
            $usersTable = null;
            try {
                $usersTable = Schema::hasTable('users');
            } catch (Throwable $e) {
                $usersTable = null;
            }
            return [
                'app' => 'Chat-Gpt-laravel',
                'ok' => true,
                'laravelVersion' => app()->version(),
                'phpVersion' => PHP_VERSION,
                'database' => $usersTable === null ? 'unavailable' : 'connected',
                'databaseDriver' => config('database.default'),
                'usersTable' => $usersTable,
                // Boolean only — the key value is never returned.
                'chatKeyConfigured' => (bool) (env('OPENROUTER_API_KEY') ?: env('OPENAI_API_KEY')),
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
            try {
                $users = Schema::hasTable('users') ? User::count() : 0;
                $database = 'connected';
            } catch (Throwable $e) {
                $users = null;
                $database = 'unavailable';
            }
            return [
                'app' => 'Chat-Gpt-laravel',
                'database' => $database,
                'users' => $users,
            ];
        }
        if ($name === 'get_config_info') {
            return [
                'appName' => config('app.name'),
                'environment' => config('app.env'),
                'debug' => (bool) config('app.debug'),
                'timezone' => config('app.timezone'),
                'locale' => config('app.locale'),
            ];
        }
        if ($name === 'get_routes_count') {
            $routes = Route::getRoutes();
            $byMethod = [];
            foreach ($routes as $route) {
                foreach ($route->methods() as $method) {
                    $byMethod[$method] = ($byMethod[$method] ?? 0) + 1;
                }
            }
            ksort($byMethod);
            return [
                'total' => count($routes),
                'byMethod' => $byMethod,
            ];
        }
        return null;
    }

    private function rpcError($id, int $code, string $message): JsonResponse
    {
        return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]]);
    }
}
