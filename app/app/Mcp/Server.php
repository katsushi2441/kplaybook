<?php

namespace App\Mcp;

use App\Models\McpLog;

/**
 * MCP の処理（JSON-RPC 1通ぶん）。2026-12-11
 * 入口は2つあり、どちらもここを通る:
 *  - HTTP: POST /mcp（McpController。合言葉で守る）
 *  - SSH : php artisan kplaybook:mcp-call（手元の mcp/kplaybook_mcp_ssh.php が SSH で呼ぶ。当社の Claude Code はこちらを使う）
 */
class Server
{
    public static function handle(array $m, string $client = 'AI', ?string $ip = null): ?array
    {
        $id = $m['id'] ?? null;
        $method = (string) ($m['method'] ?? '');
        $params = (array) ($m['params'] ?? []);
        if ($id === null && str_starts_with($method, 'notifications/')) {
            return null;
        }
        switch ($method) {
            case 'initialize':
                return ['jsonrpc' => '2.0', 'id' => $id, 'result' => [
                    'protocolVersion' => (string) ($params['protocolVersion'] ?? '2025-06-18'),
                    'capabilities' => ['tools' => (object) []],
                    'serverInfo' => ['name' => 'Kurage AI 手順書', 'version' => '0.1'],
                    'instructions' => '業務の手順書の窓口です。作業を始める前に playbook_list で当たる手順書を選び、利用者に「『◯◯』の手順書で進めます」と示してから playbook_get で全文を読み、上から順に進めてください。1行やるたびに、確かめることを実際に見て確かめ、playbook_check で記録します（済みは何を見たかを note に、対象外は理由を note に）。★の行では止まって利用者の確認を待ちます。やっていない行を済みにしないでください。手順書を書き換える道具はありません。直したほうがよいと気づいたら playbook_suggest で案を出してください。終わったら、済み・対象外・まだの行をそのまま利用者に伝えてください。',
                ]];
            case 'ping':
                return ['jsonrpc' => '2.0', 'id' => $id, 'result' => (object) []];
            case 'tools/list':
                return ['jsonrpc' => '2.0', 'id' => $id, 'result' => ['tools' => Tools::definitions()]];
            case 'tools/call':
                $name = (string) ($params['name'] ?? '');
                $args = (array) ($params['arguments'] ?? []);
                try {
                    [$result, $summary] = Tools::call($name, $args, $client);
                    McpLog::create(['tool' => $name, 'arguments' => $args, 'ok' => true, 'message' => $summary, 'client' => $client, 'ip' => $ip]);
                    return ['jsonrpc' => '2.0', 'id' => $id, 'result' => ['content' => [['type' => 'text', 'text' => json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]]]];
                } catch (\Throwable $e) {
                    McpLog::create(['tool' => $name, 'arguments' => $args, 'ok' => false, 'message' => $e->getMessage(), 'client' => $client, 'ip' => $ip]);
                    return ['jsonrpc' => '2.0', 'id' => $id, 'result' => ['isError' => true, 'content' => [['type' => 'text', 'text' => $e->getMessage()]]]];
                }
        }
        return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => -32601, 'message' => 'その操作はありません: '.$method]];
    }
}
