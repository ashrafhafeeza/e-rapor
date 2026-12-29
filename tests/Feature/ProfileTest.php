<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk()
            ->assertSee('name="foto_profil"', false);
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'nama' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->nama);
        $this->assertSame('test@example.com', $user->email);
    }

    public function test_profile_information_can_be_saved_when_email_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'nama' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame('Test User', $user->refresh()->nama);
    }

    public function test_profile_update_returns_to_the_page_that_opened_the_popout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('jabatan.index'))
            ->patch(route('profile.update'), [
                'nama' => 'Updated Name',
                'email' => $user->email,
            ]);

        $response->assertRedirect(route('jabatan.index'));
        $this->assertSame('Updated Name', $user->refresh()->nama);
    }

    public function test_user_can_upload_and_replace_their_profile_photo(): void
    {
        Storage::fake('public');
        $previousPhotoPath = 'profile-photos/previous.jpg';
        Storage::disk('public')->put($previousPhotoPath, 'old photo');
        $user = User::factory()->create(['foto_profil' => $previousPhotoPath]);

        $response = $this->actingAs($user)->from('/profile')->patch('/profile', [
            'nama' => $user->nama,
            'email' => $user->email,
            'foto_profil' => UploadedFile::fake()->image('new-photo.png'),
        ]);

        $response->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $newPhotoPath = $user->refresh()->foto_profil;
        $this->assertNotSame($previousPhotoPath, $newPhotoPath);
        Storage::disk('public')->assertExists($newPhotoPath);
        Storage::disk('public')->assertMissing($previousPhotoPath);
    }

    public function test_invalid_profile_photo_does_not_replace_the_saved_photo(): void
    {
        Storage::fake('public');
        $photoPath = 'profile-photos/current.jpg';
        Storage::disk('public')->put($photoPath, 'current photo');
        $user = User::factory()->create(['foto_profil' => $photoPath]);

        $response = $this->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'nama' => $user->nama,
                'email' => $user->email,
                'foto_profil' => UploadedFile::fake()->create('profile.pdf', 10, 'application/pdf'),
            ]);

        $response->assertSessionHasErrors('foto_profil')
            ->assertRedirect('/profile');

        $this->assertSame($photoPath, $user->refresh()->foto_profil);
        Storage::disk('public')->assertExists($photoPath);
    }

    public function test_user_can_delete_their_account(): void
    {
        Storage::fake('public');
        $photoPath = 'profile-photos/account.jpg';
        Storage::disk('public')->put($photoPath, 'account photo');
        $user = User::factory()->create(['foto_profil' => $photoPath]);

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
        Storage::disk('public')->assertMissing($photoPath);
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
