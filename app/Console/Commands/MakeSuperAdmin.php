<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class MakeSuperAdmin extends Command
{
    protected $signature = 'sekolah:make-super-admin {name} {email}';

    protected $description = 'Membuat akun Super Admin SEKOLAH';

    public function handle(): int
    {
        $password = $this->secret('Password (minimal 12 karakter)');

        $validator = Validator::make(
            ['email' => $this->argument('email'), 'password' => $password],
            ['email' => ['required', 'email', 'unique:users,email'], 'password' => ['required', Password::min(12)]]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User([
            'name' => $this->argument('name'),
            'email' => $this->argument('email'),
            'password' => Hash::make($password),
        ]);
        $user->forceFill([
            'is_super_admin' => true,
            'status' => 'active',
            'email_verified_at' => now(),
        ])->save();

        $this->info('Super Admin dibuat: '.$user->email);

        return self::SUCCESS;
    }
}