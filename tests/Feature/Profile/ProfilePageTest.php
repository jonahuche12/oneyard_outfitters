<?php

namespace Tests\Feature\Profile;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function user(): User
    {
        return User::factory()->create(['is_active' => true]);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('profile.show'))->assertRedirect(route('login'));
        $this->get(route('profile.photo'))->assertRedirect(route('login'));
    }

    public function test_the_page_shows_identity_roles_and_permissions(): void
    {
        $u = $this->user();
        $role = Role::query()->create(['name' => 'Sales Rep', 'slug' => 'sales-rep-x', 'description' => 'x']);
        $perm = Permission::query()->create(['name' => 'View leads', 'slug' => 'leads.view', 'description' => 'See the leads list']);
        $role->permissions()->attach($perm->id);
        $u->roles()->attach($role->id);

        $this->actingAs($u)->get(route('profile.show'))
            ->assertOk()
            ->assertSee($u->email)
            ->assertSee('Sales Rep')
            ->assertSee('See the leads list');
    }

    public function test_upload_shows_the_picture_and_the_stream_serves_only_the_owner(): void
    {
        $u = $this->user();
        $other = $this->user();

        $this->actingAs($u)->post(route('profile.photo.update'), ['photo' => UploadedFile::fake()->image('a.jpg')])
            ->assertRedirect(route('profile.show'));

        $this->assertNotNull($u->fresh()->profile_photo_path);
        $this->actingAs($u)->get(route('profile.photo'))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs($u)->get(route('profile.show'))->assertSee('/profile/photo', false);
        $this->actingAs($other)->get(route('profile.photo'))->assertNotFound();
    }

    public function test_a_bad_file_is_refused_with_an_error(): void
    {
        $u = $this->user();

        $this->actingAs($u)->post(route('profile.photo.update'), ['photo' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('photo');
        $this->assertNull($u->fresh()->profile_photo_path);
    }

    public function test_removing_returns_to_the_letter_circle(): void
    {
        $u = $this->user();
        $this->actingAs($u)->post(route('profile.photo.update'), ['photo' => UploadedFile::fake()->image('a.jpg')]);

        $this->actingAs($u->fresh())->delete(route('profile.photo.destroy'))->assertRedirect(route('profile.show'));

        $this->assertNull($u->fresh()->profile_photo_path);
        $this->actingAs($u->fresh())->get(route('profile.photo'))->assertNotFound();
    }

    public function test_other_users_pictures_are_never_shown_in_the_avatar(): void
    {
        $a = $this->user();
        $b = $this->user();
        $this->actingAs($a)->post(route('profile.photo.update'), ['photo' => UploadedFile::fake()->image('a.jpg')]);

        $html = view('components.ui.avatar', ['user' => $a->fresh()])->render();
        $this->actingAs($b);
        $other = \Illuminate\Support\Facades\Blade::render('<x-ui.avatar :user="$u" />', ['u' => $a->fresh()]);

        $this->assertStringNotContainsString('/profile/photo', $other);
        $this->assertStringContainsString(strtoupper(mb_substr($a->name, 0, 1)), $other);
    }
}
