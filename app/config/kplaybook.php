<?php

// Kurage AI 手順書（Kurage Playbook）の設定（2026-12-11）
return [
    // 管理画面に入れる人（カンマ区切り）。本番ではこれに載っていない人は 403
    'admin_emails' => array_values(array_filter(array_map('trim', explode(',', (string) env('KPLAYBOOK_ADMIN_EMAILS', ''))))),
    // HTTP の MCP の入口（POST /mcp）の合言葉。空なら HTTP の入口は閉じる
    'mcp_token' => (string) env('KPLAYBOOK_MCP_TOKEN', ''),
    // 公開デモ
    'demo' => (bool) env('KPLAYBOOK_DEMO', false),
    'demo_email' => (string) env('KPLAYBOOK_DEMO_EMAIL', ''),
    'demo_password' => (string) env('KPLAYBOOK_DEMO_PASSWORD', ''),
    'store_url' => (string) env('KPLAYBOOK_STORE_URL', 'https://kappstore.exbridge.jp/'),
];
