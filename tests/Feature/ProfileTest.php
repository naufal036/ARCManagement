<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@example.com', $user->email);
    $this->assertNull($user->email_verified_at);
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('user can delete their account', function () {
    $user = User::factory()->create();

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
});

test('the last active admin cannot delete their own account', function () {
    $role = Role::create(['name' => 'Admin']);
    $user = User::factory()->create(['role_id' => $role->id, 'status' => 'active']);

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', ['password' => 'password']);

    $response
        ->assertSessionHasErrors('profile')
        ->assertRedirect('/profile');

    $this->assertNotNull($user->fresh());
});

test('correct password must be provided to delete account', function () {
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
});

test('user can remove their profile avatar', function () {
    Storage::fake('public');
    $user = User::factory()->create(['avatar' => 'avatars/profile.png']);
    Storage::disk('public')->put($user->avatar, 'avatar');

    $response = $this
        ->actingAs($user)
        ->delete(route('profile.avatar.destroy'));

    $response->assertRedirect(route('profile.edit'));
    Storage::disk('public')->assertMissing('avatars/profile.png');
    expect($user->refresh()->avatar)->toBeNull();
});
