<?php

namespace Tests\Unit\Blockchain;

use App\Services\Blockchain\BlockSigner;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class BlockSignerTest extends TestCase
{
    public function test_signature_verifies_with_same_key_only(): void
    {
        $hash = hash('sha256', 'block');
        $signature = (new BlockSigner(str_repeat('k', 40)))->sign($hash);

        $this->assertTrue((new BlockSigner(str_repeat('k', 40)))->verify($hash, $signature));
        $this->assertFalse((new BlockSigner(str_repeat('x', 40)))->verify($hash, $signature));
    }

    public function test_short_key_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new BlockSigner('short');
    }
}
