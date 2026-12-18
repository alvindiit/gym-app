<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {email} {name}';
    protected $description = 'Create an admin user (or promote an existing user to admin)';

    public function handle()
    {
        $email = strtolower(trim($this->argument('email')));
        $existing = DB::table('users')->where('email', $email)->first();

        if ($existing) {
            DB::table('users')->where('id', $existing->id)->update([
                'role' => 'admin',
                'status' => 'active',
                'email_verified_at' => $existing->email_verified_at ?? now(),
            ]);
            $this->info('Existing user promoted to admin.');
            return self::SUCCESS;
        }

        $password = (string) $this->secret('Password (at least 12 characters)');
        if (strlen($password) < 12) {
            $this->error('Password is too short.');
            return self::FAILURE;
        }

        DB::table('users')->insert([
            'name' => $this->argument('name'),
            'email' => $email,
            'phone' => '-',
            'password_hash' => Hash::make($password),
            'role' => 'admin',
            'status' => 'active',
            'email_verified_at' => now(),
            'created_at' => now(),
        ]);
        $this->info('Admin created.');
        return self::SUCCESS;
    }
}
