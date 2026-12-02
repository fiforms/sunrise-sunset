<?php

namespace App\Support;

/**
 * Locates the organisation logo in the /branding folder.
 * Looks for logo.svg, then logo.png, then logo.jpg. Returns null when none exists
 * so every page and the PDF can simply omit it.
 */
class Branding
{
    /** Overrides the branding directory (used by tests); null means base_path('branding'). */
    public static ?string $directory = null;

    private const CANDIDATES = [
        'logo.svg' => 'image/svg+xml',
        'logo.png' => 'image/png',
        'logo.jpg' => 'image/jpeg',
    ];

    /** @return array{path: string, mime: string}|null */
    public static function logo(): ?array
    {
        foreach (self::CANDIDATES as $file => $mime) {
            $path = (self::$directory ?? base_path('branding')).'/'.$file;
            if (is_file($path) && is_readable($path)) {
                return ['path' => $path, 'mime' => $mime];
            }
        }

        return null;
    }

    /** Data URI for embedding in the PDF, or null if there is no usable logo. */
    public static function logoDataUri(): ?string
    {
        $logo = self::logo();
        if (! $logo) {
            return null;
        }

        $data = @file_get_contents($logo['path']);

        return $data === false || $data === '' ? null : 'data:'.$logo['mime'].';base64,'.base64_encode($data);
    }
}
