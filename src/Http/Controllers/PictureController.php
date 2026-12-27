<?php

namespace MauricioDulce\PeakTools\Http\Controllers;

use CraftCms\Cms\Asset\Elements\Asset;
use Illuminate\Http\Request;
use MauricioDulce\PeakTools\Support\PictureEffects;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves an image with effects. URLs are signed, so only the ones the site renders are generated.
 */
class PictureController
{
    public function __invoke(Request $request, int $id): BinaryFileResponse
    {
        abort_unless($request->hasValidRelativeSignature(), 403);

        $asset = Asset::find()->id($id)->status(null)->site('*')->unique()->one();
        abort_if($asset === null, 404);

        $path = PictureEffects::generate($asset, $request->query());

        return response()->file($path, [
            'Content-Type' => mime_content_type($path) ?: 'application/octet-stream',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
