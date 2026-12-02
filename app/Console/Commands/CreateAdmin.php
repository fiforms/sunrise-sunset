<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;

#[Signature('admin:create {email} {--name=Admin} {--password= : Omit to be prompted}')]
#[Description('Create (or reset the password of) an admin user')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $password = $this->option('password') ?: password('Password (min 8 characters)');

        if (strlen($password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        $user = User::query()->updateOrCreate(
            ['email' => $this->argument('email')],
            ['name' => $this->option('name'), 'password' => $password],
        );

        $this->info("Admin {$user->email} is ready. Log in at /admin/login");

        return self::SUCCESS;
    }
}
