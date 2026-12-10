<?php

namespace Tests\Feature\Database;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Owner decision (10 December 2026): one clock, Africa/Kigali, for the application and the database session. */
class TimezoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_and_the_database_session_use_africa_kigali(): void
    {
        $this->assertSame('Africa/Kigali', config('app.timezone'));
        $this->assertSame('Africa/Kigali', DB::selectOne('show timezone')->TimeZone);
        $this->assertSame('+02:00', now()->format('P'));
    }

    public function test_a_row_written_by_the_application_and_one_stamped_by_the_database_agree(): void
    {
        $byApplication = AuditLog::query()->create(['entity_type' => 'tz', 'entity_id' => 'tz', 'action' => 'tz.application', 'created_at' => now()]);
        DB::table('audit_logs')->insert(['id' => (string) Str::uuid(), 'entity_type' => 'tz', 'entity_id' => 'tz', 'action' => 'tz.database']);

        $database = DB::table('audit_logs')->where('action', 'tz.database')->value('created_at');
        $this->assertLessThan(5, abs(now()->diffInSeconds(Carbon::parse($database), false)), 'both clocks show the same wall time');
        $this->assertNotNull($byApplication->fresh());
    }
}
