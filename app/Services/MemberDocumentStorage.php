<?php

namespace App\Services;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

final class MemberDocumentStorage
{
    // Admin and front share member records but can have separate private upload roots.
    public static function locate(int $vendorId, string $path): ?FilesystemAdapter
    {
        if (!preg_match('~^member-documents/'.$vendorId.'/[a-zA-Z0-9_-]+\\.[a-zA-Z0-9]+$~D', $path)) {
            return null;
        }

        $local = Storage::disk('local');
        if ($local->exists($path)) {
            return $local;
        }

        $root = config('filesystems.member_document_peer_root');
        if (!$root || !is_dir($root)) {
            return null;
        }

        $peer = Storage::build(['driver' => 'local', 'root' => $root]);
        return $peer->exists($path) ? $peer : null;
    }
}
