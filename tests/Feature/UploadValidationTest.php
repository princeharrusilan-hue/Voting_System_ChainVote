<?php

namespace Tests\Feature;

use App\Models\Election;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsElections;
use Tests\TestCase;

class UploadValidationTest extends TestCase
{
    use BuildsElections, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function draftPosition()
    {
        $election = Election::factory()->create();

        return $election->positions()->create(['title' => 'President']);
    }

    public function test_valid_photo_is_stored_with_a_random_name(): void
    {
        $position = $this->draftPosition();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.positions.candidates.store', $position), [
            'name' => 'Test Candidate', 'ballot_number' => 1,
            'photo' => UploadedFile::fake()->image('my photo.png', 300, 300),
        ])->assertRedirect();

        $path = $position->candidates()->sole()->photo_path;
        $this->assertMatchesRegularExpression('#^candidates/[A-Za-z0-9]{40}\.png$#', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_php_file_is_rejected(): void
    {
        $position = $this->draftPosition();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.positions.candidates.store', $position), [
            'name' => 'Test Candidate', 'ballot_number' => 1,
            'photo' => UploadedFile::fake()->create('shell.php', 5, 'application/x-php'),
        ])->assertSessionHasErrors('photo');

        $this->assertSame(0, $position->candidates()->count());
    }

    public function test_svg_and_double_extension_are_rejected(): void
    {
        $position = $this->draftPosition();
        $admin = User::factory()->admin()->create();

        foreach ([
            UploadedFile::fake()->create('logo.svg', 5, 'image/svg+xml'),
            UploadedFile::fake()->create('photo.php.jpg', 5, 'application/x-php'),
        ] as $file) {
            $this->actingAs($admin)->post(route('admin.positions.candidates.store', $position), [
                'name' => 'Test', 'ballot_number' => 1, 'photo' => $file,
            ])->assertSessionHasErrors('photo');
        }
    }

    public function test_oversized_stance_image_is_rejected(): void
    {
        $election = $this->activeElection();
        $comelec = User::factory()->comelec()->create();
        $candidate = $election->positions->first()->candidates->first();

        $this->actingAs($comelec)->put(route('comelec.stance.update', $candidate), [
            'image' => UploadedFile::fake()->image('big.jpg')->size(config('voting.uploads.stance_max_kb') + 1),
        ])->assertSessionHasErrors('image');
    }

    public function test_comelec_can_upload_and_delete_stance_image(): void
    {
        $election = $this->activeElection();
        $comelec = User::factory()->comelec()->create();
        $candidate = $election->positions->first()->candidates->first();

        $this->actingAs($comelec)->put(route('comelec.stance.update', $candidate), [
            'image' => UploadedFile::fake()->image('infographic.png', 800, 600),
            'favor_text' => "Point one\nPoint two",
            'against_text' => 'Concern one',
        ])->assertRedirect();

        $path = $candidate->fresh()->stanceMedia->image_path;
        Storage::disk('public')->assertExists($path);

        $this->actingAs($comelec)->delete(route('comelec.stance.image.destroy', $candidate))->assertRedirect();
        Storage::disk('public')->assertMissing($path);
        $this->assertSame(['Point one', 'Point two'], $candidate->fresh()->stanceMedia->favorPoints());
    }
}
