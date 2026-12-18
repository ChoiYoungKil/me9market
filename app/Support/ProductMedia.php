<?php

namespace App\Support;

final class ProductMedia
{
    public static function url(string $path): string
    {
        $peer = config('filesystems.product_media_peer_url');
        if ($peer && preg_match('~^front/images/product_images/(small|medium|large)/[^/\\\\?#]+\.(?:png|jpe?g|gif|webp)$~iD', $path)
            && ! is_file(public_path(rawurldecode($path)))) {
            return rtrim($peer, '/').'/'.$path;
        }

        return asset($path);
    }
}
