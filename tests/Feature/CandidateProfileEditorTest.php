<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsElections;
use Tests\TestCase;

class CandidateProfileEditorTest extends TestCase
{
    use BuildsElections, RefreshDatabase;

    public function test_staff_can_save_all_sections_at_once_and_stale_edits_are_rejected(): void
    {
        Storage::fake('public');
        $election = $this->activeElection();
        $candidate = $election->positions->first()->candidates->first();
        $url = route('comelec.candidates.profile.update', $candidate);
        $this->actingAs(User::factory()->comelec()->create());
        $data = ['revision' => $candidate->profileRevision(), 'complete' => 1,
            'platforms' => [['title' => 'Library access', 'description' => 'Extend opening hours.']],
            'experiences' => [['title' => 'Delegate', 'year' => '2025']],
            'favor_text' => 'Open minutes', 'against_text' => 'Closed meetings',
            'background_theme' => 'custom', 'background_image' => UploadedFile::fake()->image('cover.png'),
            'image' => UploadedFile::fake()->image('stances.jpg')];
        $this->put($url, $data)->assertSessionHasNoErrors()->assertRedirect(route('comelec.candidates.show', $candidate));
        $candidate->refresh();
        $this->assertSame('Library access', $candidate->platforms->sole()->title);
        $this->assertSame('Delegate', $candidate->experiences->sole()->title);
        $this->assertSame('Open minutes', $candidate->stanceMedia->favor_text);
        Storage::disk('public')->assertExists([$candidate->stanceMedia->image_path, $candidate->viewSetting->custom_background_path]);
        unset($data['background_image'], $data['image']);
        $this->put($url, $data)->assertSessionHasErrors('revision');
        $data['revision'] = $candidate->profileRevision();
        $old = $candidate->stanceMedia->image_path;
        $this->put($url, ['remove_image' => 1, 'experiences' => []] + $data)->assertSessionHasNoErrors();
        $this->assertSame(0, $candidate->experiences()->count());
        Storage::disk('public')->assertMissing($old);
        $this->assertSame('President Candidate A', $candidate->fresh()->name);
    }

    public function test_unrelated_rows_incomplete_forms_and_voter_edits_are_rejected(): void
    {
        $election = $this->activeElection();
        [$first, $second] = $election->positions->first()->candidates;
        $item = $second->platforms()->create(['title' => 'Original']);
        $url = route('comelec.candidates.profile.update', $first);
        $data = ['revision' => $first->profileRevision(), 'complete' => 1, 'background_theme' => 'inherit',
            'platforms' => [['id' => $item->id, 'title' => 'Different candidate']]];
        $this->actingAs($this->eligibleVoter($election))->put($url, $data)->assertForbidden();
        $this->actingAs(User::factory()->comelec()->create())->put($url, $data)->assertSessionHasErrors('platforms.0.id');
        unset($data['complete'], $data['platforms']);
        $this->put($url, $data)->assertSessionHasErrors('complete');
        $this->assertSame('Original', $item->fresh()->title);
    }
}
