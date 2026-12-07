<?php

use App\Models\User;

it('stores the language on the signed-in account and applies it on subsequent requests', function (): void {
    $firstUser = User::factory()->create(['locale' => 'id']);
    $secondUser = User::factory()->create(['locale' => 'id']);

    $this->actingAs($firstUser)
        ->patch(route('profile.locale.update'), ['locale' => 'en'])
        ->assertRedirect(route('profile.edit'));

    $this->assertDatabaseHas('users', ['id' => $firstUser->getKey(), 'locale' => 'en']);
    $this->assertDatabaseHas('users', ['id' => $secondUser->getKey(), 'locale' => 'id']);

    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Language Settings')
        ->assertSee('Sign out');

    $this->post(route('logout'));

    $this->post(route('login'), ['email' => $firstUser->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Language Settings');

    $this->post(route('logout'));
    $this->post(route('login'), ['email' => $secondUser->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    $this->actingAs($secondUser)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Pengaturan Bahasa')
        ->assertSee('Keluar');
});

it('rejects unsupported language choices and leaves the stored preference unchanged', function (): void {
    $user = User::factory()->create(['locale' => 'id']);

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.locale.update'), ['locale' => 'fr'])
        ->assertSessionHasErrors('locale');

    $this->assertDatabaseHas('users', ['id' => $user->getKey(), 'locale' => 'id']);
});
