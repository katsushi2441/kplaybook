<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * 画面に入る人を作る（2026-12-11）。
 *   php artisan kplaybook:make-admin admin@example.co.jp "山田 太郎"
 * パスワードはその場で作って1回だけ表示する。同じメールの人がいれば、パスワードを作り直す。
 * 入れるのは .env の KPLAYBOOK_ADMIN_EMAILS に書いたメールの人だけ（書き足すのを忘れると 403）。
 */
class MakeAdmin extends Command
{
    protected $signature = 'kplaybook:make-admin {email} {name=管理者}';

    protected $description = '画面に入る人を1人作る（パスワードは1回だけ表示）';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('メールアドレスの形になっていません。');
            return self::FAILURE;
        }
        $pw = Str::password(16, symbols: false);
        $u = User::firstOrNew(['email' => $email]);
        if (! $u->exists) { $u->name = (string) $this->argument('name'); }
        $u->password = Hash::make($pw);
        $u->save();
        $this->info("利用者: {$email}");
        $this->line("パスワード: {$pw}");
        if (! in_array($email, array_map('strtolower', (array) config('kplaybook.admin_emails')), true)) {
            $this->warn('このメールは KPLAYBOOK_ADMIN_EMAILS にまだありません。.env に書き足して php artisan optimize してください。');
        }
        $this->line('入ったら、右上の名前の「プロフィール」からパスワードを変えてください。');
        return self::SUCCESS;
    }
}
