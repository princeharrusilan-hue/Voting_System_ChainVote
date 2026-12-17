<?php

namespace Tests\Unit\Blockchain;

use App\Services\Blockchain\ProofOfWork;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ProofOfWorkTest extends TestCase
{
    public function test_mined_hash_meets_difficulty(): void
    {
        $result = (new ProofOfWork)->mine(fn (int $n) => hash('sha256', "header|{$n}"), 3);

        $this->assertStringStartsWith('000', $result['hash']);
        $this->assertSame(hash('sha256', "header|{$result['nonce']}"), $result['hash']);
    }

    public function test_difficulty_zero_accepts_first_nonce(): void
    {
        $result = (new ProofOfWork)->mine(fn (int $n) => hash('sha256', "x{$n}"), 0);

        $this->assertSame(0, $result['nonce']);
    }

    public function test_meets_difficulty(): void
    {
        $this->assertTrue(ProofOfWork::meetsDifficulty('000abc', 3));
        $this->assertFalse(ProofOfWork::meetsDifficulty('00abc', 3));
    }

    public function test_gives_up_after_max_attempts(): void
    {
        $this->expectException(RuntimeException::class);

        (new ProofOfWork(maxAttempts: 5))->mine(fn () => 'ffff', 4);
    }
}
