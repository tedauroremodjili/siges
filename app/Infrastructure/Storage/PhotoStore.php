<?php

namespace App\Infrastructure\Storage;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Optional ID photo of a student or a staff member, kept on the private disk of the
 * school. A new photo replaces the old one (whose file is deleted); "remove_photo"
 * takes it away; nothing sent keeps the current one.
 */
class PhotoStore
{
    public const RULES = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];

    /** @return string|null the path to store in photo_path */
    public function apply(Request $request, ?string $current, int $schoolId, string $folder): ?string
    {
        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store("schools/{$schoolId}/{$folder}", 'local');
            $this->delete($current);

            return $path;
        }
        if ($request->boolean('remove_photo')) {
            $this->delete($current);

            return null;
        }

        return $current;
    }

    /** Inline image (data URI) for a page, or null when there is no photo. */
    public static function src(?string $path): ?string
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return null;
        }
        $mime = Storage::disk('local')->mimeType($path) ?: 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('local')->get($path));
    }

    private function delete(?string $path): void
    {
        if ($path && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }
}
