<?php

namespace Tests\Feature\Farm;

use App\Models\Animal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

class AnimalPhotoTest extends TestCase
{
    use BuildsFarmData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function png(int $w = 40, int $h = 30): UploadedFile
    {
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, imagecolorallocate($im, 10, 120, 60));
        $path = tempnam(sys_get_temp_dir(), 'png');
        imagepng($im, $path);

        return new UploadedFile($path, 'cow.png', 'image/png', null, true);
    }

    public function test_a_valid_image_is_stored_privately_as_a_fresh_jpeg_and_served_to_authorized_users(): void
    {
        $account = $this->makeAccount();
        $user = $this->farmManager($account);
        $animal = $this->animal($account);

        $this->inAccount($user, $account)->post("/animals/{$animal->id}/photo", ['photo' => $this->png()])->assertSessionHasNoErrors();

        $path = $this->unscoped(fn () => $animal->fresh()->photo_url);
        $this->assertStringStartsWith("animals/{$account->id}/", $path);
        $this->assertStringEndsWith('.jpg', $path);
        Storage::disk('local')->assertExists($path);
        $this->assertStringStartsWith("\xFF\xD8\xFF", Storage::disk('local')->get($path), 'stored bytes are a JPEG, not the upload');

        $response = $this->get("/animals/{$animal->id}/photo")->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('image/jpeg', $response->headers->get('Content-Type'));
        $this->get("/animals/{$animal->id}")->assertSee(route('animals.photo.show', $animal), false);
    }

    public function test_non_images_and_disguised_files_are_rejected(): void
    {
        $account = $this->makeAccount();
        $user = $this->farmManager($account);
        $animal = $this->animal($account);
        $this->inAccount($user, $account);

        $php = UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo "pwned"; ?>');
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $pdf = UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf');
        $big = UploadedFile::fake()->image('big.jpg')->size(5000);

        foreach ([$php, $svg, $pdf, $big] as $file) {
            $this->post("/animals/{$animal->id}/photo", ['photo' => $file])->assertSessionHasErrors('photo');
        }

        $this->post("/animals/{$animal->id}/photo", [])->assertSessionHasErrors('photo');
        $this->assertNull($this->unscoped(fn () => $animal->fresh()->photo_url));
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_large_images_are_scaled_down(): void
    {
        $account = $this->makeAccount();
        $animal = $this->animal($account);
        $this->inAccount($this->farmManager($account), $account)->post("/animals/{$animal->id}/photo", ['photo' => $this->png(3200, 2400)])->assertSessionHasNoErrors();

        [$w, $h] = getimagesizefromstring(Storage::disk('local')->get($this->unscoped(fn () => $animal->fresh()->photo_url)));
        $this->assertSame([1600, 1200], [$w, $h]);
    }

    public function test_replacing_and_removing_a_photo_deletes_the_old_file(): void
    {
        $account = $this->makeAccount();
        $animal = $this->animal($account);
        $this->inAccount($this->farmManager($account), $account);

        $this->post("/animals/{$animal->id}/photo", ['photo' => $this->png()]);
        $first = $this->unscoped(fn () => $animal->fresh()->photo_url);
        $this->post("/animals/{$animal->id}/photo", ['photo' => $this->png(50, 50)]);
        $second = $this->unscoped(fn () => $animal->fresh()->photo_url);

        $this->assertNotSame($first, $second);
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($second);

        $this->delete("/animals/{$animal->id}/photo")->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($second);
        $this->assertNull($this->unscoped(fn () => $animal->fresh()->photo_url));
        $this->get("/animals/{$animal->id}/photo")->assertNotFound();
    }

    public function test_photos_obey_permissions_and_account_isolation(): void
    {
        $a = $this->makeAccount();
        $b = $this->makeAccount();
        $animal = $this->animal($a);
        $this->inAccount($this->farmManager($a), $a)->post("/animals/{$animal->id}/photo", ['photo' => $this->png()]);

        $viewer = $this->memberOf($a, ['animals.view'], 'viewer');
        $this->inAccount($viewer, $a)->get("/animals/{$animal->id}/photo")->assertOk();
        $this->post("/animals/{$animal->id}/photo", ['photo' => $this->png()])->assertForbidden();
        $this->delete("/animals/{$animal->id}/photo")->assertForbidden();

        $nobody = $this->memberOf($a, ['farms.view'], 'nobody');
        $this->inAccount($nobody, $a)->get("/animals/{$animal->id}/photo")->assertForbidden();

        $this->inAccount($this->farmManager($b), $b);
        $this->get("/animals/{$animal->id}/photo")->assertNotFound();
        $this->post("/animals/{$animal->id}/photo", ['photo' => $this->png()])->assertNotFound();
        $this->delete("/animals/{$animal->id}/photo")->assertNotFound();
    }

    public function test_deleting_an_animal_removes_its_photo_file(): void
    {
        $account = $this->makeAccount();
        $animal = $this->animal($account);
        $this->inAccount($this->farmManager($account), $account)->post("/animals/{$animal->id}/photo", ['photo' => $this->png()]);
        $path = $this->unscoped(fn () => $animal->fresh()->photo_url);

        $this->delete("/animals/{$animal->id}")->assertRedirect('/animals');

        Storage::disk('local')->assertMissing($path);
        $this->assertNull($this->unscoped(fn () => Animal::query()->find($animal->id)));
    }

    public function test_the_stored_file_is_not_reachable_through_a_public_url(): void
    {
        $account = $this->makeAccount();
        $animal = $this->animal($account);
        $this->inAccount($this->farmManager($account), $account)->post("/animals/{$animal->id}/photo", ['photo' => $this->png()]);
        $path = $this->unscoped(fn () => $animal->fresh()->photo_url);

        $this->app['auth']->forgetGuards();
        $this->get('/storage/'.$path)->assertNotFound();
        $this->get("/animals/{$animal->id}/photo")->assertRedirect('/login');
    }
}
