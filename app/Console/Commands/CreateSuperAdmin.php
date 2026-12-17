<?php

namespace App\Console\Commands;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\InitialPasswordService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateSuperAdmin extends Command
{
    protected $signature = 'astrea:create-super-admin {--email= : Email address} {--name= : Full name}';

    protected $description = 'Create a Super Admin account and print a one-time link to set its password';

    public function handle(InitialPasswordService $setup, AuditLogger $audit): int
    {
        $email = $this->option('email') ?: $this->ask('Email');
        $name = $this->option('name') ?: $this->ask('Name');

        $validator = Validator::make(compact('email', 'name'), [
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'name' => ['required', 'string', 'max:120'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User(['name' => $name, 'email' => strtolower($email), 'locale' => 'en']);
        $user->forceFill([
            'role' => Role::SuperAdmin,
            'status' => AccountStatus::Active,
            'business_id' => null,
            // Unusable random password until the owner sets one through the link.
            'password' => Hash::make(Str::random(64)),
            'must_set_password' => true,
        ])->save();

        $audit->log('super_admin.created', $user, after: ['email' => $user->email]);

        $url = $setup->issue($user);

        $this->info('Super Admin created.');
        $this->line('Open this one-time link to set the password (valid '.config('astrea.initial_password_ttl.super_admin').' minutes):');
        $this->line($url);
        $this->warn('Two-factor authentication must be enabled after the first sign-in.');

        return self::SUCCESS;
    }
}
