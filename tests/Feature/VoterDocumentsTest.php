<?php

namespace Tests\Feature;

use App\Models\Ballot;
use App\Services\Blockchain\Blockchain;
use App\Services\VoterDocuments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsElections;
use Tests\TestCase;

class VoterDocumentsTest extends TestCase
{
    use BuildsElections, RefreshDatabase;

    public function test_private_code_sheet_numbers_each_code_and_links_to_password_recovery(): void
    {
        $sheet = VoterDocuments::recoveryCodes(['DEMOA-DEMOA', 'DEMOB-DEMOB']);
        $this->assertStringContainsString("01   DEMOA-DEMOA\r\n02   DEMOB-DEMOB", $sheet);
        $this->assertStringContainsString(route('password.request'), $sheet);
        $this->assertStringNotContainsString(route('verify.show'), $sheet);
    }

    public function test_downloads_distinguish_a_recorded_ballot_from_a_verified_seal(): void
    {
        $election = $this->activeElection(['title' => 'Students & Facultés']);
        $this->voteThroughUi($this->eligibleVoter($election), $election, $this->formSelections($election));
        $code = Ballot::sole()->receipt_hash;
        $receipt = VoterDocuments::ballotReceipt($election->title, $code);
        $this->assertStringContainsString("Students & Facultés\r\nYour ballot was received.", $receipt);
        $this->assertStringContainsString("\r\n".$code."\r\n", $receipt);
        $this->assertStringContainsString(route('verify.show'), $receipt);
        $check = fn () => $this->post(route('verify.check'), ['receipt' => $code])->assertOk()->assertSee('Download verification')->viewData('result');
        $pending = VoterDocuments::verification($code, $check());
        $this->assertStringContainsString('Pending seal', $pending);
        $this->assertStringNotContainsString('Verified in block', $pending);
        app(Blockchain::class)->seal($election, true);
        $result = $check();
        $sealed = VoterDocuments::verification($code, $result);
        $this->assertStringContainsString('Verified in block #'.$result['block']->block_index, $sealed);
        $this->assertStringContainsString('PHT', $sealed);
        $result['proof_valid'] = false;
        $failed = VoterDocuments::verification($code, $result);
        $this->assertStringContainsString('Verification needs attention', $failed);
        $this->assertStringNotContainsString('Verified in block', $failed);
        $this->post(route('verify.check'), ['receipt' => str_repeat('f', 64)])->assertOk()->assertDontSee('Download verification');
    }
}
