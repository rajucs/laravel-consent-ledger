<?php

namespace Rajucs\ConsentLedger\Http;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

// Serves the package's own CSS and JavaScript, so there is nothing to publish
// or rebuild after an upgrade. The URL changes when the file does.
class AssetController
{
    private const ASSETS = [
        'script' => [__DIR__.'/../../resources/js/consent.js', 'text/javascript'],
        'style' => [__DIR__.'/../../resources/css/consent.css', 'text/css'],
    ];

    public static function url(string $asset): string
    {
        return route("consent.{$asset}", ['v' => substr((string) md5_file(self::ASSETS[$asset][0]), 0, 8)]);
    }

    public function script(): BinaryFileResponse
    {
        return $this->serve('script');
    }

    public function style(): BinaryFileResponse
    {
        return $this->serve('style');
    }

    private function serve(string $asset): BinaryFileResponse
    {
        [$path, $type] = self::ASSETS[$asset];

        return response()->file($path, [
            'Content-Type' => $type.'; charset=UTF-8',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
