<?php

namespace Tests\Feature\Dairy;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\SupplierCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;
use ZipArchive;

class RelationshipImportTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private Account $mcc;

    private User $mccUser;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        [$this->mcc, $this->mccUser] = $this->dairyParty('Nyagatare MCC', ['view_suppliers', 'create_suppliers', 'create_customers', 'view_customers', 'view_sales']);
    }

    private const HEADER = 'first_name,last_name,phone,email,national_id,address,price_per_liter,cooperative_member,bank_name,bank_account_number';

    private function csv(array $lines, string $header = self::HEADER): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('suppliers.csv', $header."\n".implode("\n", $lines)."\n");
    }

    private function preview(UploadedFile $file, string $kind = 'supplier', ?User $user = null)
    {
        return $this->inAccount($user ?? $this->mccUser, $this->mcc)->post('/supplier-relationships/import/preview', ['kind' => $kind, 'file' => $file]);
    }

    private function tokenOf($response): string
    {
        preg_match('/name="token" value="([0-9a-f-]{36})"/', $response->getContent(), $m);

        return $m[1];
    }

    private function confirm(string $token, ?User $user = null)
    {
        return $this->inAccount($user ?? $this->mccUser, $this->mcc)->post('/supplier-relationships/import/confirm', ['token' => $token]);
    }

    private function links(): int
    {
        return $this->unscoped(fn () => SupplierCustomer::query()->count());
    }

    private function good(string $n, string $phone, string $nid): string
    {
        return "Marie{$n},Uwase,{$phone},marie{$n}@example.test,{$nid},Gatsibo,450,yes,Bank of Kigali,0123456789012";
    }

    // ------------------------------------------------------------------ templates

    public function test_the_csv_template_has_the_columns_and_an_ignored_example_line(): void
    {
        $csv = $this->inAccount($this->mccUser, $this->mcc)->get('/supplier-relationships/import/template/supplier/csv')->assertOk()->streamedContent();

        $this->assertStringContainsString(self::HEADER, $csv);
        $this->assertStringContainsString('# Example', $csv);
        $customer = $this->inAccount($this->mccUser, $this->mcc)->get('/supplier-relationships/import/template/customer/csv')->streamedContent();
        $this->assertStringContainsString('first_name,last_name,phone,email,type,price_per_liter,national_id,address', $customer);
    }

    public function test_the_excel_template_is_a_valid_workbook_with_the_header_row(): void
    {
        $bytes = $this->inAccount($this->mccUser, $this->mcc)->get('/supplier-relationships/import/template/supplier/xlsx')->assertOk()->streamedContent();
        $path = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($path, $bytes);
        $zip = new ZipArchive;

        $this->assertTrue($zip->open($path));
        $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertNotFalse(simplexml_load_string($sheet));
        $this->assertStringContainsString('national_id', $sheet);
        $this->assertStringContainsString('# Example', $sheet);
        $zip->close();
        unlink($path);
    }

    public function test_templates_need_the_matching_permission_and_a_known_kind(): void
    {
        $supplierOnly = $this->memberOf($this->mcc, ['view_suppliers', 'create_suppliers'], 'sup');

        $this->inAccount($supplierOnly, $this->mcc)->get('/supplier-relationships/import/template/customer/csv')->assertForbidden();
        $this->inAccount($supplierOnly, $this->mcc)->get('/supplier-relationships/import/template/supplier/csv')->assertOk();
        $this->inAccount($this->mccUser, $this->mcc)->get('/supplier-relationships/import/template/dog/csv')->assertNotFound();
        $this->inAccount($this->mccUser, $this->mcc)->get('/supplier-relationships/import/template/supplier/pdf')->assertNotFound();
    }

    // ------------------------------------------------------------------ preview and import

    public function test_the_preview_validates_every_row_and_writes_nothing(): void
    {
        $file = $this->csv([
            $this->good('1', '250788100001', '1199000000000001'),
            $this->good('2', '123', '1199000000000002'),                       // bad phone
            $this->good('3', '250788100003', '1199000000000001'),              // national ID repeated from line 2
            'Marie4,,250788100004,,1199000000000004,,450,no,,',                  // last name missing
            $this->good('5', '0788100005', '1199000000000005'),               // local phone format is fine
        ]);

        $page = $this->preview($file)->assertOk()->assertSee('Check before importing');
        $page->assertSee('Marie1 Uwase')->assertSee('Ready')->assertSee('Error')->assertSee('also on line 2');
        $this->assertSame(0, User::query()->where('account_type', 'supplier')->count());
        $this->assertSame(0, $this->links());
    }

    public function test_confirming_imports_the_valid_rows_and_skips_the_rest(): void
    {
        $page = $this->preview($this->csv([
            $this->good('1', '250788100001', '1199000000000001'),
            $this->good('2', '123', '1199000000000002'),
            $this->good('3', '0788100003', '1199000000000003'),
        ]));

        $this->confirm($this->tokenOf($page))->assertOk()->assertSee('Import finished')->assertSee('Marie1 Uwase')->assertSee('Imported')->assertSee('Skipped');

        $this->assertSame(['Marie1', 'Marie3'], User::query()->where('account_type', 'supplier')->orderBy('first_name')->pluck('first_name')->all());
        $this->assertSame(2, $this->links());
        $row = $this->unscoped(fn () => SupplierCustomer::query()->latest('created_at')->first());
        $this->assertSame([$this->mcc->id, '450.00', 'active'], [$row->customer_account_id, $row->price_per_liter, $row->relationship_status->value]);
        $this->assertSame('cooperative_member', User::query()->where('first_name', 'Marie1')->value('supplier_segment'));
        $this->assertSame('250788100003', User::query()->where('first_name', 'Marie3')->value('phone'));
    }

    public function test_existing_people_are_skipped_at_preview_and_never_duplicated(): void
    {
        $this->makeUser(['phone' => '250788100001', 'email' => 'taken@example.test']);

        $this->preview($this->csv([$this->good('1', '250788100001', '1199000000000001'), $this->good('2', '250788100002', '1199000000000002')]))->assertSee('already exists');
        $this->assertSame(0, $this->links());
    }

    public function test_a_row_that_becomes_a_duplicate_between_preview_and_confirm_is_skipped_safely(): void
    {
        $token = $this->tokenOf($this->preview($this->csv([$this->good('1', '250788100001', '1199000000000001'), $this->good('2', '250788100002', '1199000000000002')])));
        $this->makeUser(['phone' => '250788100001']); // someone registers the same phone in the meantime

        $this->confirm($token)->assertOk();
        $this->assertSame(1, $this->links());
        $this->assertSame(['Marie2'], User::query()->where('account_type', 'supplier')->pluck('first_name')->all());
    }

    public function test_an_import_can_only_be_confirmed_once_and_only_by_its_owner(): void
    {
        $token = $this->tokenOf($this->preview($this->csv([$this->good('1', '250788100001', '1199000000000001')])));
        $other = $this->memberOf($this->mcc, ['view_suppliers', 'create_suppliers'], 'other');

        $this->confirm($token, $other)->assertSessionHasErrors('token'); // another user cannot use it
        $this->assertSame(0, $this->links());
        $this->confirm($token)->assertOk();
        $this->confirm($token)->assertSessionHasErrors('token'); // single use
        $this->assertSame(1, $this->links());
    }

    public function test_the_downloaded_template_round_trips_and_its_example_line_is_ignored(): void
    {
        $template = $this->inAccount($this->mccUser, $this->mcc)->get('/supplier-relationships/import/template/supplier/csv')->streamedContent();
        $file = UploadedFile::fake()->createWithContent('t.csv', $template."\n".$this->good('9', '250788199999', '1199000000000009')."\n");

        $page = $this->preview($file)->assertOk()->assertSee('Marie9 Uwase')->assertDontSee('# Example');
        $this->confirm($this->tokenOf($page))->assertOk();
        $this->assertSame(1, $this->links(), 'only the real row was imported, not the example');
    }

    public function test_header_aliases_semicolons_and_a_byte_order_mark_are_accepted(): void
    {
        $content = "\xEF\xBB\xBFFirst Name;Last Name;Telephone;National ID;Price\nAmina;Kayitesi;0788 200 200;1199000000000010;500\n";
        $page = $this->preview(UploadedFile::fake()->createWithContent('a.csv', $content))->assertOk();

        $this->confirm($this->tokenOf($page))->assertOk();
        $this->assertSame(['Amina Kayitesi', '250788200200'], [User::query()->where('first_name', 'Amina')->value('name'), User::query()->where('first_name', 'Amina')->value('phone')]);
    }

    public function test_an_excel_file_is_read_including_numeric_cells(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'x');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('xl/sharedStrings.xml', '<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>first_name</t></si><si><t>last_name</t></si><si><t>phone</t></si><si><t>national_id</t></si><si><t>price_per_liter</t></si><si><t>Eric</t></si><si><t>Habimana</t></si></sst>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            .'<row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c><c r="C1" t="s"><v>2</v></c><c r="D1" t="s"><v>3</v></c><c r="E1" t="s"><v>4</v></c></row>'
            .'<row r="2"><c r="A2" t="s"><v>5</v></c><c r="B2" t="s"><v>6</v></c><c r="C2"><v>250788300300</v></c><c r="D2" t="inlineStr"><is><t>1199000000000020</t></is></c><c r="E2"><v>475.5</v></c></row></sheetData></worksheet>');
        $zip->close();
        $file = UploadedFile::fake()->createWithContent('s.xlsx', (string) file_get_contents($path));
        unlink($path);

        $this->confirm($this->tokenOf($this->preview($file)->assertOk()))->assertOk();
        $this->assertSame('250788300300', User::query()->where('first_name', 'Eric')->value('phone'));
        $this->assertSame('475.50', $this->unscoped(fn () => SupplierCustomer::query()->sole()->price_per_liter));
    }

    public function test_customers_can_be_imported_with_a_type_and_an_optional_price(): void
    {
        $file = UploadedFile::fake()->createWithContent('c.csv', "first_name,last_name,phone,email,type,price_per_liter,national_id,address\nJean,Mugabo,250788400400,,collector,650,,Kigali\nPaul,Nkusi,250788400401,,,,,\nBad,Type,250788400402,,owner,,,\n");
        $page = $this->preview($file, 'customer')->assertOk();

        $this->confirm($this->tokenOf($page))->assertOk();
        $this->assertSame(['collector', 'customer'], [User::query()->where('first_name', 'Jean')->sole()->account_type->value, User::query()->where('first_name', 'Paul')->sole()->account_type->value]);
        $this->assertSame(0, User::query()->where('first_name', 'Bad')->count());
        $this->assertSame(['650.00', '0.00'], $this->unscoped(fn () => SupplierCustomer::query()->where('supplier_account_id', $this->mcc->id)->orderByDesc('price_per_liter')->pluck('price_per_liter')->all()));
    }

    // ------------------------------------------------------------------ bad files and permissions

    public function test_bad_files_are_refused_with_a_clear_message(): void
    {
        $this->preview(UploadedFile::fake()->createWithContent('e.csv', ''))->assertSessionHasErrors('file');
        $this->preview(UploadedFile::fake()->createWithContent('m.csv', "first_name,last_name\nA,B\n"))->assertSessionHasErrors(['file' => __('dairy.import.errors.missing_columns', ['columns' => 'phone, national_id, price_per_liter'])]);
        $this->preview(UploadedFile::fake()->createWithContent('h.csv', self::HEADER."\n# only a comment\n"))->assertSessionHasErrors(['file' => __('dairy.import.errors.no_rows')]);
        $this->preview(UploadedFile::fake()->createWithContent('x.xlsx', 'not a zip'))->assertSessionHasErrors(['file' => __('dairy.import.errors.file_unreadable')]);
        $this->preview(UploadedFile::fake()->createWithContent('run.exe', 'MZ'))->assertSessionHasErrors('file');
        $this->preview(UploadedFile::fake()->create('big.csv', 3000))->assertSessionHasErrors('file');

        $many = array_map(fn ($i) => $this->good((string) $i, '2507881'.str_pad((string) $i, 5, '0', STR_PAD_LEFT), '11990000'.str_pad((string) $i, 8, '0', STR_PAD_LEFT)), range(1, 301));
        $this->preview($this->csv($many))->assertSessionHasErrors(['file' => __('dairy.import.errors.file_too_many_rows')]);
        $this->assertSame(0, $this->links());
    }

    public function test_it_needs_the_permission_of_the_kind_being_imported(): void
    {
        $viewer = $this->memberOf($this->mcc, ['view_suppliers'], 'viewer');
        $supplierOnly = $this->memberOf($this->mcc, ['view_suppliers', 'create_suppliers'], 'sup');

        $this->inAccount($viewer, $this->mcc)->get('/supplier-relationships/import')->assertForbidden();
        $this->preview($this->csv([$this->good('1', '250788100001', '1199000000000001')]), 'supplier', $viewer)->assertForbidden();
        $this->preview(UploadedFile::fake()->createWithContent('c.csv', "first_name,last_name,phone\nA,B,250788100001\n"), 'customer', $supplierOnly)->assertForbidden();
        $this->inAccount($supplierOnly, $this->mcc)->get('/supplier-relationships/import')->assertOk()->assertSee('Suppliers')->assertDontSee('value="customer"', false);
    }

    public function test_the_audit_trail_has_counts_only_and_the_report_is_private_to_its_owner(): void
    {
        $page = $this->preview($this->csv([$this->good('1', '250788100001', '1199000000000001'), $this->good('2', '123', '1199000000000002')]));
        $result = $this->confirm($this->tokenOf($page))->assertOk();

        $encoded = json_encode(AuditLog::query()->where('action', 'supplier-relationships.imported')->sole()->changes);
        $this->assertEqualsCanonicalizing(['kind' => 'supplier', 'imported' => 1, 'skipped' => 0], json_decode($encoded, true));

        preg_match('#import/report/([0-9a-f-]{36})#', $result->getContent(), $m);
        $csv = $this->inAccount($this->mccUser, $this->mcc)->get("/supplier-relationships/import/report/{$m[1]}")->assertOk()->streamedContent();
        $this->assertStringContainsString('imported', $csv);
        $other = $this->memberOf($this->mcc, ['view_suppliers', 'create_suppliers'], 'other');
        $this->inAccount($other, $this->mcc)->get("/supplier-relationships/import/report/{$m[1]}")->assertNotFound();
    }

    public function test_old_preview_and_report_files_are_purged(): void
    {
        Storage::disk('local')->put('imports/u1/old.json', '{}');
        Storage::disk('local')->put('imports/u1/new.json', '{}');
        touch(Storage::disk('local')->path('imports/u1/old.json'), now()->subHours(5)->getTimestamp());

        $this->artisan('gemura:imports:purge')->assertSuccessful();

        Storage::disk('local')->assertMissing('imports/u1/old.json');
        Storage::disk('local')->assertExists('imports/u1/new.json');
    }

    public function test_the_import_pages_render_in_kinyarwanda_and_the_tab_is_linked(): void
    {
        $this->inAccount($this->mccUser, $this->mcc)->withSession(['locale' => 'rw'])->get('/supplier-relationships/import')->assertOk()->assertSee(__('dairy.import.title', [], 'rw'));
        $this->inAccount($this->mccUser, $this->mcc)->get('/supplier-relationships/new')->assertSee(route('supplier-relationships.import'), false);
    }
}
