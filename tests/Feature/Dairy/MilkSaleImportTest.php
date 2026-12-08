<?php

namespace Tests\Feature\Dairy;

use App\Models\MilkSale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

class MilkSaleImportTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private array $w;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->w = $this->mccWorld();
        $this->unscoped(function () {
            $this->w['f1User']->forceFill(['phone' => '250788100001', 'default_account_id' => $this->w['f1']->id])->save();
            $this->w['f2User']->forceFill(['phone' => '250788100002', 'default_account_id' => $this->w['f2']->id])->save();
            $this->w['outsiderUser']->forceFill(['phone' => '250788100009', 'default_account_id' => $this->w['outsider']->id])->save();
        });
    }

    private function csv(array $lines): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('sales.csv', "sale_date,direction,phone,quantity,unit_price,notes\n".implode("\n", $lines)."\n");
    }

    private function preview(UploadedFile $file)
    {
        return $this->inAccount($this->w['mccUser'], $this->w['mcc'])->post('/milk-sales/import/preview', ['file' => $file]);
    }

    private function token($response): string
    {
        preg_match('/name="token" value="([0-9a-f-]{36})"/', $response->getContent(), $m);

        return $m[1];
    }

    private function sales(): int
    {
        return $this->unscoped(fn () => MilkSale::query()->count());
    }

    public function test_a_total_price_can_replace_or_confirm_the_unit_price(): void
    {
        $day = now()->subDay()->format('Y-m-d');
        $file = UploadedFile::fake()->createWithContent('sales.csv', "sale_date,direction,phone,quantity,total_price\n$day,bought,0788100001,40,18000\n$day,bought,0788100002,10,5000\n");
        $page = $this->preview($file)->assertOk()->assertSee('450.00')->assertSee('18,000.00');
        $this->inAccount($this->w['mccUser'], $this->w['mcc'])->post('/milk-sales/import/confirm', ['token' => $this->token($page)])->assertOk();

        $sale = $this->unscoped(fn () => MilkSale::query()->where('supplier_account_id', $this->w['f1']->id)->sole());
        $this->assertSame('450.00', $sale->unit_price);
        $this->assertSame('500.00', $this->unscoped(fn () => MilkSale::query()->where('supplier_account_id', $this->w['f2']->id)->sole()->unit_price));
    }

    public function test_a_total_that_disagrees_with_litres_times_price_is_flagged(): void
    {
        $day = now()->subDay()->format('Y-m-d');
        $file = UploadedFile::fake()->createWithContent('sales.csv', "sale_date,direction,phone,quantity,unit_price,total_price\n$day,bought,0788100001,40,450,17000\n$day,bought,0788100002,40,450,18000\n$day,bought,0788100001,3,,abc\n");
        $this->preview($file)->assertOk()->assertSee('gives 18000.00')->assertSee('The total price must be a number');
        $this->assertSame(0, $this->sales());
    }

    public function test_the_template_downloads_and_the_page_is_reachable(): void
    {
        $this->inAccount($this->w['mccUser'], $this->w['mcc'])->get('/milk-sales/import')->assertOk()->assertSee('Import milk sales');
        $csv = $this->inAccount($this->w['mccUser'], $this->w['mcc'])->get('/milk-sales/import/template/csv')->assertOk();
        $this->assertStringContainsString('sale_date,direction,phone,quantity,unit_price,total_price,notes', $csv->streamedContent());
        $this->inAccount($this->w['mccUser'], $this->w['mcc'])->get('/milk-sales/import/template/xlsx')->assertOk();
        $this->inAccount($this->w['mccUser'], $this->w['mcc'])->get('/milk-sales')->assertSee(route('milk-sales.import'), false);
    }

    public function test_a_preview_saves_nothing_and_confirming_records_the_valid_rows_once(): void
    {
        $day = now()->subDay()->format('Y-m-d');
        $page = $this->preview($this->csv(["$day,bought,0788100001,40,,Morning", "$day,bought,250788100002,10.5,500,", "$day,bought,0788100009,5,,", "$day,sold,0788100001,5,,"]))->assertOk();
        $this->assertSame(0, $this->sales());
        $page->assertSee('Ready')->assertSee('No supplier of yours has the phone 250788100009')->assertSee('No customer of yours has the phone 250788100001');

        $token = $this->token($page);
        $this->inAccount($this->w['mccUser'], $this->w['mcc'])->post('/milk-sales/import/confirm', ['token' => $token])->assertOk();
        $this->assertSame(2, $this->sales());

        $first = $this->unscoped(fn () => MilkSale::query()->where('supplier_account_id', $this->w['f1']->id)->sole());
        $this->assertSame(['pending', '450.00', '40.00', $this->w['mcc']->id, $this->w['mccUser']->id], [$first->status->value, $first->unit_price, $first->quantity, $first->customer_account_id, $first->recorded_by]);
        $second = $this->unscoped(fn () => MilkSale::query()->where('supplier_account_id', $this->w['f2']->id)->sole());
        $this->assertSame('500.00', $second->unit_price);

        $this->inAccount($this->w['mccUser'], $this->w['mcc'])->post('/milk-sales/import/confirm', ['token' => $token])->assertSessionHasErrors('token');
        $this->assertSame(2, $this->sales());
    }

    public function test_bad_rows_are_explained_and_duplicates_are_caught(): void
    {
        $day = now()->subDay()->format('Y-m-d');
        $future = now()->addDays(5)->format('Y-m-d');
        $this->saleBetween($this->w['f2'], $this->w['mcc'], $this->w['mccUser'], ['quantity' => '7.00', 'sale_at' => now()->subDay()]);

        $page = $this->preview($this->csv([
            'not-a-date,bought,0788100001,5,,', "$future,bought,0788100001,5,,", "$day,sideways,0788100001,5,,", "$day,bought,0788100001,0,,", "$day,bought,0788100001,5,abc,",
            "$day,bought,12345,5,,", "$day,bought,0788100001,8,,", "$day,bought,0788100001,8,,", "$day,bought,0788100002,7,,",
        ]))->assertOk();

        $page->assertSee('not a valid date')->assertSee('cannot be in the future')->assertSee('Direction must be sold or bought')->assertSee('Litres must be a number')
            ->assertSee('The price must be a number')->assertSee('appears on line 8')->assertSee('already recorded');
        $this->assertSame(1, $this->sales());
    }

    public function test_missing_columns_and_wrong_files_are_rejected(): void
    {
        $this->inAccount($this->w['mccUser'], $this->w['mcc'])->post('/milk-sales/import/preview', ['file' => UploadedFile::fake()->createWithContent('a.csv', "sale_date,phone\n2026-01-01,0788100001\n")])->assertSessionHasErrors('file');
        $this->inAccount($this->w['mccUser'], $this->w['mcc'])->post('/milk-sales/import/preview', ['file' => UploadedFile::fake()->createWithContent('a.exe', 'x')])->assertSessionHasErrors('file');
    }

    public function test_another_account_cannot_confirm_someone_elses_preview_and_outsiders_cannot_import(): void
    {
        $day = now()->subDay()->format('Y-m-d');
        $token = $this->token($this->preview($this->csv(["$day,bought,0788100001,40,,"])));

        $this->inAccount($this->w['f1User'], $this->w['f1'])->post('/milk-sales/import/confirm', ['token' => $token])->assertSessionHasErrors('token');
        $this->assertSame(0, $this->sales());

        [$lonely, $lonelyUser] = $this->dairyParty('Reader', ['view_sales']);
        $this->inAccount($lonelyUser, $lonely)->get('/milk-sales/import')->assertForbidden();
        $this->inAccount($lonelyUser, $lonely)->post('/milk-sales/import/preview', ['file' => $this->csv(["$day,sold,0788100001,1,,"])])->assertForbidden();
    }

    public function test_the_page_renders_in_kinyarwanda(): void
    {
        $this->inAccount($this->w['mccUser'], $this->w['mcc'])->withSession(['locale' => 'rw'])->get('/milk-sales/import')->assertOk()->assertSee(__('dairy.sale_import.title', [], 'rw'));
    }
}
