<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kurage AI 手順書（Kurage Playbook）の表（2026-12-11）
 *
 * - playbooks        手順書。形は Kurage AI Mail（kaimail_playbook）の手順書と同じ
 *                    （当たるとき・行ごとの「やること／確かめること／当たる条件／止まる」・止まるところ）
 * - playbook_versions 手順書を直すたびに、直す前でなく「直したあとの全文」と、なぜ直したかを1行残す
 * - playbook_runs    1回の作業の記録（どの手順書の何版で、何の件か）
 * - playbook_checks  行ごとのしるし（済み・まだ・対象外と、何を見て確かめたか）。書き換えずに足していく
 * - playbook_suggestions AI が出した直しの案。手順書そのものは人が画面で直す（AI は書き換えられない）
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('playbooks', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();            // 手順書の記号（AI が引くときの名前。pv-make など）
            $t->string('title');
            $t->string('category')->default('その他');
            $t->json('match')->nullable();          // {when:[], say:[], not:[], ask:[]}
            $t->json('steps')->nullable();          // [{do, check, when, stop}]
            $t->json('stops')->nullable();          // 止まるところ（全体の決まり）
            $t->text('note')->nullable();           // 手順書の前置き（何のための手順か）
            $t->unsignedInteger('version')->default(1);
            $t->boolean('active')->default(true);
            $t->string('updated_by')->nullable();
            $t->timestamps();
        });
        Schema::create('playbook_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('playbook_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('version');
            $t->json('snapshot');                   // その版の全文
            $t->text('reason')->nullable();          // なぜ直したか
            $t->string('by')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->unique(['playbook_id', 'version']);
        });
        Schema::create('playbook_runs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('playbook_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('version');          // 始めたときの版（あとで手順書を直しても、この記録はその版の行で見る）
            $t->string('title');                     // 何の件か
            $t->string('ref')->nullable();           // 手がかり（メールの URL・受注番号・フォルダなど）
            $t->string('by')->nullable();
            $t->string('status')->default('open');   // open=まだ残っている / done=全部済み・対象外 / closed=人が閉じた
            $t->timestamps();
        });
        Schema::create('playbook_checks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('run_id')->constrained('playbook_runs')->cascadeOnDelete();
            $t->unsignedInteger('step');             // 1 から
            $t->string('state');                     // done / todo / na
            $t->text('note')->nullable();            // 何を見て確かめたか・対象外の理由
            $t->string('by')->nullable();
            $t->timestamp('at')->nullable();
            $t->index(['run_id', 'step']);
        });
        Schema::create('playbook_suggestions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('playbook_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');                     // ひとこと
            $t->text('body');                        // どこをどう直すか・なぜ
            $t->string('by')->nullable();
            $t->string('status')->default('open');   // open / applied / rejected
            $t->text('answer')->nullable();          // 人の返事
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('playbook_suggestions');
        Schema::dropIfExists('playbook_checks');
        Schema::dropIfExists('playbook_runs');
        Schema::dropIfExists('playbook_versions');
        Schema::dropIfExists('playbooks');
    }
};
