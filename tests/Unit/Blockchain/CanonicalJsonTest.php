<?php

namespace Tests\Unit\Blockchain;

use App\Services\Blockchain\CanonicalJson;
use PHPUnit\Framework\TestCase;

class CanonicalJsonTest extends TestCase
{
    public function test_key_order_does_not_change_output(): void
    {
        $a = CanonicalJson::encode(['b' => 1, 'a' => ['y' => 2, 'x' => 3]]);
        $b = CanonicalJson::encode(['a' => ['x' => 3, 'y' => 2], 'b' => 1]);

        $this->assertSame($a, $b);
        $this->assertSame('{"a":{"x":3,"y":2},"b":1}', $a);
    }

    public function test_lists_keep_their_order(): void
    {
        $this->assertSame('[3,1,2]', CanonicalJson::encode([3, 1, 2]));
    }

    public function test_round_trip_produces_identical_string(): void
    {
        $original = CanonicalJson::encode(['salt' => 'ab/cd', 'name' => 'Niño', 'v' => null]);

        $this->assertSame($original, CanonicalJson::encode(CanonicalJson::decode($original)));
    }
}
