<?php

namespace App\Console\Commands;

use App\Enums\ActiveStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreateOwner extends Command
{
    protected $signature = 'syahara:buat-user {--role=owner : owner, admin, atau editor}';

    protected $description = 'Membuat akun untuk login ke Syahara Studio';

    public function handle(): int
    {
        $role = UserRole::tryFrom((string) $this->option('role'));

        if (! $role) {
            $this->error('Role tidak dikenal. Pilih: owner, admin, atau editor.');

            return self::FAILURE;
        }

        $data = [
            'name' => $this->ask('Nama'),
            'email' => Str::lower(trim((string) $this->ask('Email'))),
            'password' => $this->secret('Password (minimal 12 karakter)'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', Password::min(12)],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::create([...$data, 'role' => $role, 'status' => ActiveStatus::Active]);
        $this->info("Akun {$role->label()} untuk {$data['email']} berhasil dibuat. Login di /login.");

        return self::SUCCESS;
    }
}
