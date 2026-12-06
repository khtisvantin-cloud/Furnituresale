<?php

namespace App\Support;

final class PublicMediaUrl
{
    /**
     * Resolve a stored image path (public disk, public path, or full URL) into a displayable URL.
     */
    public static function resolve(?string $path): ?string
    {
        $trimmed = trim((string) ($path ?? ''));

        if ($trimmed === '') {
            return null;
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }

        $normalized = ltrim(str_replace('\\', '/', $trimmed), '/');

        if (str_starts_with($normalized, 'storage/')) {
            return asset($normalized);
        }

        if (is_file(public_path($normalized))) {
            return asset($normalized);
        }

        return asset('storage/'.$normalized);
    }
}
