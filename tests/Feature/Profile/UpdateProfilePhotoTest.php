<?php

namespace Tests\Feature\Profile;

use App\Actions\Profile\UpdateProfilePhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UpdateProfilePhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function user(bool $active = true): User
    {
        return User::factory()->create(['is_active' => $active]);
    }

    public function test_a_picture_is_stored_as_a_png_under_a_uuid_name(): void
    {
        $u = $this->user();
        app(UpdateProfilePhoto::class)->set($u, UploadedFile::fake()->image('me.jpg', 900, 600));

        $this->assertStringStartsWith('profile-photos/', $u->fresh()->profile_photo_path);
        $this->assertStringEndsWith('.png', $u->fresh()->profile_photo_path);
        $this->assertStringNotContainsString('me', basename($u->fresh()->profile_photo_path));
        Storage::disk('local')->assertExists($u->fresh()->profile_photo_path);
    }

    public function test_large_pictures_are_scaled_down_to_512_pixels(): void
    {
        $u = $this->user();
        app(UpdateProfilePhoto::class)->set($u, UploadedFile::fake()->image('big.png', 2000, 1000));

        $info = getimagesizefromstring(Storage::disk('local')->get($u->fresh()->profile_photo_path));
        $this->assertSame(512, $info[0]);
        $this->assertSame(256, $info[1]);
    }

    public function test_replacing_deletes_the_old_file(): void
    {
        $u = $this->user();
        $action = app(UpdateProfilePhoto::class);
        $action->set($u, UploadedFile::fake()->image('a.jpg'));
        $first = $u->fresh()->profile_photo_path;
        $action->set($u->fresh(), UploadedFile::fake()->image('b.jpg'));

        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($u->fresh()->profile_photo_path);
    }

    public function test_removing_clears_the_column_and_the_file(): void
    {
        $u = $this->user();
        $action = app(UpdateProfilePhoto::class);
        $action->set($u, UploadedFile::fake()->image('a.jpg'));
        $path = $u->fresh()->profile_photo_path;
        $action->remove($u->fresh());

        $this->assertNull($u->fresh()->profile_photo_path);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_a_non_image_is_refused_and_nothing_changes(): void
    {
        $u = $this->user();
        $this->expectException(ValidationException::class);
        try {
            app(UpdateProfilePhoto::class)->set($u, UploadedFile::fake()->createWithContent('x.jpg', 'not an image'));
        } finally {
            $this->assertNull($u->fresh()->profile_photo_path);
        }
    }

    public function test_a_gif_is_refused(): void
    {
        $this->expectException(ValidationException::class);
        app(UpdateProfilePhoto::class)->set($this->user(), UploadedFile::fake()->image('a.gif'));
    }

    public function test_an_oversized_file_is_refused(): void
    {
        $this->expectException(ValidationException::class);
        app(UpdateProfilePhoto::class)->set($this->user(), UploadedFile::fake()->image('a.jpg')->size(3000));
    }

    public function test_an_inactive_user_cannot_set_a_picture(): void
    {
        $this->expectException(ValidationException::class);
        app(UpdateProfilePhoto::class)->set($this->user(false), UploadedFile::fake()->image('a.jpg'));
    }

    public function test_the_column_is_not_mass_assignable(): void
    {
        $u = $this->user();
        $u->fill(['profile_photo_path' => 'profile-photos/evil.png']);

        $this->assertNull($u->profile_photo_path);
    }
}
