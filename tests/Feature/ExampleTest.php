<?php

use App\Models\User;

test('guests visiting the root are redirected to login', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
});

test('authenticated users visiting the root are redirected to their dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertRedirect(route('dashboard', ['current_team' => $user->currentTeam->slug]));
});
