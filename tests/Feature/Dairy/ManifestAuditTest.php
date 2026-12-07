<?php

namespace Tests\Feature\Dairy;

use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

/** The manifest workflow: the other party is told at each step, and the page explains the volume position. */
class ManifestAuditTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private function notifications($user): int
    {
        return $this->unscoped(fn () => Notification::withoutGlobalScopes()->where('user_id', $user->id)->count());
    }

    public function test_each_step_tells_the_other_party(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser'], '100');
        $m = $this->manifestFor($d, [[$w['f1'], '60', 'A'], [$w['f2'], '40', 'B']], 'draft');
        $before = [$this->notifications($w['mccUser']), $this->notifications($w['opUser'])];

        $this->inAccount($w['opUser'], $w['op'])->post("/manifests/{$m->id}/submit")->assertSessionHasNoErrors();
        $this->assertSame($before[0] + 1, $this->notifications($w['mccUser']), 'the MCC hears about the submission');
        $this->assertSame($before[1], $this->notifications($w['opUser']), 'the submitter is not told about their own action');

        $this->inAccount($w['mccUser'], $w['mcc'])->post("/manifests/{$m->id}/reject", ['reason' => 'Wrong farmer'])->assertSessionHasNoErrors();
        $this->assertSame($before[1] + 1, $this->notifications($w['opUser']), 'the operator hears about the rejection');

        $this->inAccount($w['mccUser'], $w['mcc'])->post("/manifests/{$m->id}/reopen")->assertSessionHasNoErrors();
        $this->assertSame($before[1] + 2, $this->notifications($w['opUser']));
    }

    public function test_the_page_explains_the_volume_position(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser'], '100');
        $m = $this->manifestFor($d, [[$w['f1'], '60', 'A']], 'draft');

        $this->inAccount($w['mccUser'], $w['mcc'])->get("/manifests/{$m->id}")->assertOk()->assertSee('Less than the gate volume');

        $full = $this->manifestFor($this->delivery($w['mcc'], $w['op'], $w['mccUser'], '100'), [[$w['f1'], '100', 'A']], 'draft');
        $this->inAccount($w['mccUser'], $w['mcc'])->get("/manifests/{$full->id}")->assertSee('Within the allowed tolerance');
    }

    public function test_a_manifest_declaring_less_than_the_gate_can_still_be_submitted(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser'], '100');
        $m = $this->manifestFor($d, [[$w['f1'], '60', 'A']], 'draft');

        $this->inAccount($w['opUser'], $w['op'])->post("/manifests/{$m->id}/submit")->assertSessionHasNoErrors();
        $this->assertSame('submitted', $this->unscoped(fn () => $m->fresh()->status->value));
    }

    public function test_a_farmer_who_is_not_a_party_cannot_act_on_a_manifest(): void
    {
        $w = $this->mccWorld();
        $m = $this->manifestFor($this->delivery($w['mcc'], $w['op'], $w['mccUser'], '100'), [[$w['f1'], '60', 'A']], 'draft');

        $this->inAccount($w['f2User'], $w['f2'])->post("/manifests/{$m->id}/submit")->assertStatus(404);
        $this->inAccount($w['opUser'], $w['op'])->post("/manifests/{$m->id}/accept")->assertForbidden();
    }
}
