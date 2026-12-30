<?php

namespace Tests\Feature;

use App\Filament\Resources\Playbooks\Pages\EditPlaybook;
use App\Filament\Resources\Suggestions\Pages\ViewSuggestion;
use App\Models\Playbook;
use App\Models\PlaybookSuggestion;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ScreenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
        config(['kplaybook.admin_emails' => ['a@example.com']]);
        $this->actingAs(User::factory()->create(['email' => 'a@example.com']));
    }

    public function test_the_edit_screen_has_no_english_heading(): void
    {
        $p = Playbook::create(['slug' => 'a-b', 'title' => '架空', 'version' => 1, 'active' => true, 'match' => [], 'stops' => [],
            'steps' => [['do' => '見る', 'check' => '', 'when' => '', 'stop' => false]]]);
        $html = Livewire::test(EditPlaybook::class, ['record' => $p->id])->assertOk()->html();
        $this->assertStringNotContainsString('Steps', strip_tags($html));
    }

    public function test_the_suggestion_starts_at_the_left_edge_and_is_escaped(): void
    {
        $s = PlaybookSuggestion::create(['title' => '案', 'body' => "1行目\n  2行目 <b>x</b>", 'status' => 'open', 'by' => 'AI']);
        Livewire::test(ViewSuggestion::class, ['record' => $s->id])->assertOk()
            ->assertSeeHtml('<div style="white-space:pre-wrap">1行目'."\n".'  2行目 &lt;b&gt;x&lt;/b&gt;</div>');
    }
}
