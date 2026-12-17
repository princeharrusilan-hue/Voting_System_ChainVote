<?php

namespace App\Services\Blockchain;

/**
 * Outcome of a chain validation run.
 */
final class ChainValidationResult
{
    public const STATUS_VALID = 'valid';
    public const STATUS_TAMPERED = 'tampered';
    public const STATUS_UNTRUSTED = 'untrusted';

    /**
     * @param  array<int, string>  $statuses  block_index => valid|tampered|untrusted
     */
    public function __construct(
        public readonly bool $valid,
        public readonly int $blockCount,
        public readonly ?int $firstInvalidIndex,
        public readonly ?string $reason,
        public readonly array $statuses,
        public readonly ?string $headHash,
        public readonly int $checkedAtMs,
    ) {}

    public function statusOf(int $blockIndex): string
    {
        return $this->statuses[$blockIndex] ?? self::STATUS_UNTRUSTED;
    }

    public function toArray(): array
    {
        return [
            'valid' => $this->valid,
            'block_count' => $this->blockCount,
            'first_invalid_index' => $this->firstInvalidIndex,
            'reason' => $this->reason,
            'statuses' => $this->statuses,
            'head_hash' => $this->headHash,
            'checked_at_ms' => $this->checkedAtMs,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            valid: (bool) $data['valid'],
            blockCount: (int) $data['block_count'],
            firstInvalidIndex: $data['first_invalid_index'],
            reason: $data['reason'],
            statuses: $data['statuses'],
            headHash: $data['head_hash'],
            checkedAtMs: (int) $data['checked_at_ms'],
        );
    }
}
