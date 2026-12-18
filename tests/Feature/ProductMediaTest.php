<?php

namespace Tests\Feature;

use App\Support\ProductMedia;
use Tests\TestCase;

class ProductMediaTest extends TestCase
{
    public function test_remote_fallback_only_applies_to_missing_public_product_images(): void
    {
        $path = 'front/images/product_images/large/sample-on-other-server.png';
        config(['filesystems.product_media_peer_url' => null]);
        $this->assertSame(asset($path), ProductMedia::url($path));
        config(['filesystems.product_media_peer_url' => 'https://images.example.test/']);
        $this->assertSame('https://images.example.test/'.$path, ProductMedia::url($path));
        foreach (['front/images/product_images/small/no-image.png', 'documents/private.png',
            'front/images/product_images/large/other/sample.png', 'front/images/product_images/small/test.txt'] as $local) {
            $this->assertSame(asset($local), ProductMedia::url($local));
        }
    }
}
