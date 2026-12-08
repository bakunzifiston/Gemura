<?php

namespace Tests\Feature\Recovery;

use App\Models\AuditLog;
use App\Services\Recovery\ApprovedCorrections;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

class ApprovedCorrectionsTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->useStoragePath(sys_get_temp_dir().'/gemura-test-storage-'.bin2hex(random_bytes(4))); // logs these tests write never touch the real storage folder
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $f) {
            @unlink($f);
        }

        parent::tearDown();
    }

    private function csv(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'corr');
        $this->files[] = $path;
        file_put_contents($path, implode("\n", [implode(',', ApprovedCorrections::COLUMNS), ...array_map(fn ($r) => implode(',', $r), $rows)])."\n");

        return $path;
    }

    private function sale(): string
    {
        [$mcc, $user] = $this->dairyParty('MCC', ['view_sales']);
        [$farm] = $this->dairyParty('Farm', ['view_sales']);
        $sale = $this->saleBetween($farm, $mcc, $user, ['sale_at' => '1901-03-24 21:49:42']);

        return $sale->id;
    }

    private function row(string $id, string $old = '1901-03-24 21:49:42', string $new = '2025-03-24 08:00:00', string $by = 'Jane Owner'): array
    {
        return ['milk_sales', $id, 'sale_at', $old, $new, $by, 'APPR-1', 'date confirmed from paper record'];
    }

    public function test_an_approved_date_is_applied_logged_audited_and_can_be_rolled_back(): void
    {
        $id = $this->sale();
        $tool = app(ApprovedCorrections::class);
        $plan = $tool->plan($this->csv([$this->row($id)]));
        $this->assertTrue($plan['ok']);

        $log = $tool->apply($plan);
        $this->files[] = $log;
        $this->assertSame('2025-03-24 08:00:00', DB::table('milk_sales')->where('id', $id)->value('sale_at'));
        $this->assertSame(1, AuditLog::query()->where('action', 'recovery.correction_applied')->count());

        $this->assertSame(1, $tool->rollback($log));
        $this->assertSame('1901-03-24 21:49:42', DB::table('milk_sales')->where('id', $id)->value('sale_at'));
        $this->assertSame(1, AuditLog::query()->where('action', 'recovery.correction_rolled_back')->count());
    }

    public function test_a_stale_file_unapproved_rows_other_columns_and_impossible_dates_are_refused_and_nothing_is_applied(): void
    {
        $id = $this->sale();
        $tool = app(ApprovedCorrections::class);

        $stale = $tool->plan($this->csv([$this->row($id, old: '2020-01-01 00:00:00')]));
        $anon = $tool->plan($this->csv([$this->row($id, by: '')]));
        $other = $tool->plan($this->csv([['milk_sales', $id, 'quantity', '1', '2', 'Jane', 'A', 'r']]));
        $future = $tool->plan($this->csv([$this->row($id, new: now()->addYear()->format('Y-m-d H:i:s'))]));
        $invented = $tool->plan($this->csv([$this->row($id, new: '1901-03-25 00:00:00')]));

        foreach ([$stale, $anon, $other, $future, $invented] as $plan) {
            $this->assertFalse($plan['ok']);
        }

        $this->expectException(InvalidArgumentException::class);
        $tool->apply($stale);
    }

    public function test_a_national_id_can_be_cleared_only_with_an_approval(): void
    {
        $user = $this->makeUser(['nid' => '1111111111111111']);
        $tool = app(ApprovedCorrections::class);

        $plan = $tool->plan($this->csv([['users', $user->id, 'nid', '1111111111111111', '', 'Jane Owner', 'APPR-2', 'placeholder ID']]));
        $this->assertTrue($plan['ok']);
        $log = $tool->apply($plan);
        $this->files[] = $log;

        $this->assertNull(DB::table('users')->where('id', $user->id)->value('nid'));
        $tool->rollback($log);
        $this->assertSame('1111111111111111', DB::table('users')->where('id', $user->id)->value('nid'));
    }
}
