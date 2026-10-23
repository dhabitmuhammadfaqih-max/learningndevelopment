<?php

use App\Models\User;

it('lets two accounts with the same name log in separately by NIK', function () {
    $first = User::factory()->create([
        'name' => 'Badrudin', 'username' => 'badrudin', 'nik' => '1001', 'password' => bcrypt('rahasia123'),
    ]);
    $second = User::factory()->create([
        'name' => 'Badrudin', 'username' => 'badrudin_2', 'nik' => '1002', 'password' => bcrypt('rahasia456'),
    ]);

    $this->post('/login', ['username' => '1002', 'password' => 'rahasia456'])
        ->assertRedirect();
    $this->assertAuthenticatedAs($second);

    auth()->logout();

    $this->post('/login', ['username' => 'badrudin', 'password' => 'rahasia123']);
    $this->assertAuthenticatedAs($first);
});

it('rejects a wrong password even when the NIK exists', function () {
    User::factory()->create(['username' => 'budi', 'nik' => '2001', 'password' => bcrypt('benar')]);

    $this->post('/login', ['username' => '2001', 'password' => 'salah'])
        ->assertSessionHasErrors('username');
    $this->assertGuest();
});
