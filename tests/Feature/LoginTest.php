<?php

use App\Models\School;
use App\Models\User;

function murid(School $school, string $nis, string $username): User
{
    $u = User::factory()->create(['username' => $username]);
    $school->members()->create(['user_id' => $u->id, 'role' => 'student', 'nis' => $nis]);

    return $u;
}

it('login dengan email', function () {
    $u = User::factory()->create();
    $this->post('/login', ['login' => $u->email, 'password' => 'password']);
    $this->assertAuthenticatedAs($u);
});

it('login dengan username', function () {
    $u = User::factory()->create(['username' => 'budi.s']);
    $this->post('/login', ['login' => 'budi.s', 'password' => 'password']);
    $this->assertAuthenticatedAs($u);
});

it('login dengan NIS yang unik', function () {
    $u = murid(School::factory()->active()->create(), '12345', 'siswa1');
    $this->post('/login', ['login' => '12345', 'password' => 'password']);
    $this->assertAuthenticatedAs($u);
});

it('menolak NIS yang sama di dua sekolah (ambigu)', function () {
    murid(School::factory()->active()->create(), '777', 'siswa-a');
    murid(School::factory()->active()->create(), '777', 'siswa-b');
    $this->post('/login', ['login' => '777', 'password' => 'password']);
    $this->assertGuest();
});

it('menolak password salah', function () {
    $u = User::factory()->create();
    $this->post('/login', ['login' => $u->email, 'password' => 'salah'])->assertSessionHasErrors('login');
    $this->assertGuest();
});

it('menolak akun suspended dan pending walau password benar', function () {
    $s = User::factory()->create(['status' => 'suspended']);
    $p = User::factory()->create(['status' => 'pending']);

    $this->post('/login', ['login' => $s->email, 'password' => 'password']);
    $this->assertGuest();
    $this->post('/login', ['login' => $p->email, 'password' => 'password']);
    $this->assertGuest();
});

it('username tidak bisa meniru email orang lain', function () {
    $korban = User::factory()->create(['email' => 'korban@contoh.id']);
    User::factory()->create(['username' => 'korban@contoh.id']); // lolos factory, tapi login tetap pakai email
    $this->post('/login', ['login' => 'korban@contoh.id', 'password' => 'password']);
    $this->assertAuthenticatedAs($korban);
});

it('memblokir setelah 5 percobaan gagal, bahkan dengan password benar', function () {
    $u = User::factory()->create();

    foreach (range(1, 5) as $i) {
        $this->post('/login', ['login' => $u->email, 'password' => 'salah']);
    }

    $this->post('/login', ['login' => $u->email, 'password' => 'password'])->assertSessionHasErrors('login');
    $this->assertGuest();
});

it('registrasi akun bebas tidak tersedia', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'X', 'email' => 'x@contoh.id',
        'password' => 'Rahasia#2026x', 'password_confirmation' => 'Rahasia#2026x',
    ])->assertNotFound();

    expect(\App\Models\User::where('email', 'x@contoh.id')->exists())->toBeFalse();
});