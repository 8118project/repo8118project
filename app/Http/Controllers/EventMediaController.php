<?php

namespace App\Http\Controllers;

use App\Models\EventMedia;
use Illuminate\Http\Response;

class EventMediaController extends Controller
{
    public function show(int $id, string $filename = '')
    {
        EventMedia::ensureTable();

        $media = EventMedia::findOrFail($id);
        $safeName = str_replace(['"', "\r", "\n"], '', $media->filename ?: $filename ?: 'document');

        return new Response($media->content, 200, [
            'Content-Type' => $media->mime_type ?: 'application/octet-stream',
            'Content-Length' => (string) strlen((string) $media->content),
            'Content-Disposition' => 'inline; filename="' . $safeName . '"',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
