<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

#[Signature('app:create-admin-user {name} {email}')]
#[Description('Create a Coffee Hotel administrator account')]
class CreateAdminUser extends Command
{
    public function handle(): int
    {
        $email = Str::lower((string) $this->argument('email'));
        if (User::where('email', $email)->exists()) {
            $this->error('Email tersebut sudah digunakan.');

            return self::FAILURE;
        }

        $password = $this->secret('Password administrator (minimal 8 karakter)');
        $confirmation = $this->secret('Ulangi password');
        $validator = Validator::make([
            'name' => $this->argument('name'),
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin = User::create([
            'name' => $this->argument('name'),
            'email' => $email,
            'password' => $password,
        ]);
        $admin->role = 'admin';
        $admin->save();

        $this->info('Akun administrator berhasil dibuat.');

        return self::SUCCESS;
    }
}
