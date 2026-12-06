<?php

namespace App\Http\Controllers\Farm;

use App\Http\Controllers\Controller;
use App\Models\Animal;
use App\Services\Audit\AuditLogger;
use App\Services\Media\ImageSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Animal photographs: validated, re-encoded (strips EXIF/GPS and any embedded payload),
 * stored on the private disk and only ever served through this authorized controller.
 */
class AnimalPhotoController extends Controller
{
    public function show(Animal $animal): StreamedResponse
    {
        $this->authorize('view', $animal);
        abort_unless(filled($animal->photo_url) && Storage::disk('local')->exists($animal->photo_url), 404);

        return Storage::disk('local')->response($animal->photo_url, null, [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
            'Content-Disposition' => 'inline',
        ]);
    }

    public function store(Request $request, Animal $animal, AuditLogger $audit, ImageSanitizer $images): RedirectResponse
    {
        $this->authorize('update', $animal);

        $request->validate(['photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);
        $encoded = $images->toJpeg((string) $request->file('photo')->getRealPath());

        $path = "animals/{$animal->account_id}/".Str::uuid().'.jpg';
        Storage::disk('local')->put($path, $encoded);

        $old = $animal->photo_url;
        $animal->forceFill(['photo_url' => $path])->save(); // animals has no updated_by column

        if ($old) {
            Storage::disk('local')->delete($old);
        }

        $audit->record('animals.photo_set', 'animals', (string) $animal->getKey(), $request->user());

        return redirect()->route('animals.show', $animal)->with('status', __('crud.messages.updated'));
    }

    public function destroy(Request $request, Animal $animal, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $animal);

        if (filled($animal->photo_url)) {
            Storage::disk('local')->delete($animal->photo_url);
            $animal->forceFill(['photo_url' => null])->save();
            $audit->record('animals.photo_removed', 'animals', (string) $animal->getKey(), $request->user());
        }

        return redirect()->route('animals.show', $animal)->with('status', __('crud.messages.deleted'));
    }
}
