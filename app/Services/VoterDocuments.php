<?php

namespace App\Services;

class VoterDocuments
{
    /** @param list<string> $codes */
    public static function recoveryCodes(array $codes): string
    {
        $lines = [
            'Keep this file private. Each code can reset your password once.',
            '',
            'ONE-TIME CODES',
        ];
        foreach ($codes as $index => $code) {
            $lines[] = sprintf('%02d   %s', $index + 1, $code);
        }

        return self::document('Password recovery codes', [
            ...$lines, '',
            'RESET YOUR PASSWORD',
            route('password.request'),
            'Choose Recovery code. Enter your student ID or email, one unused',
            'code and a new password.',
            '',
            'Creating a new set replaces all codes in this file.',
        ]);
    }

    public static function ballotReceipt(string $election, string $code): string
    {
        return self::document('Ballot receipt', [
            $election, 'Your ballot was received.', '',
            'RECEIPT CODE', $code, '',
            'VERIFY RECEIPT', route('verify.show'),
            'Enter the full receipt code to check whether your ballot is sealed.',
        ]);
    }

    /** The text records the result of this check, including an unsuccessful proof. */
    public static function verification(string $code, array $result): string
    {
        if ($result['state'] === 'pending') {
            $status = ['Pending seal', 'Your vote is recorded. Check again later for the block number.'];
        } else {
            $block = $result['block'];
            $chainValid = $result['integrity']->valid;
            $proofValid = $result['proof_valid'];
            $status = [
                $chainValid && $proofValid ? 'Verified in block #'.$block->block_index : 'Verification needs attention',
                'Block number   '.$block->block_index,
                'Chain check    '.($chainValid ? 'Passed' : 'Failed'),
                'Receipt proof  '.($proofValid ? 'Passed' : 'Failed'),
            ];
            if (! $chainValid || ! $proofValid) {
                $status[] = 'Contact COMELEC with your receipt code.';
            }
        }

        return self::document('Receipt verification', [
            $result['election']->title,
            'Checked '.now('Asia/Manila')->format('M j, Y \a\t g:i A').' PHT', '',
            'RESULT', ...$status, '',
            'RECEIPT CODE', $code, '',
            'CHECK AGAIN', route('verify.show'),
        ]);
    }

    private static function document(string $title, array $lines): string
    {
        $rule = str_repeat('-', 48);

        return implode("\r\n", [config('app.name'), strtoupper($title), $rule, '', ...$lines, '', $rule, '']);
    }
}
