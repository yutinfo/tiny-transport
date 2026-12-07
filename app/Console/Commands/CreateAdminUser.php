<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Create the first admin on a real server without seeding demo accounts.
 * The password is asked interactively (hidden), never passed as an argument,
 * so it does not end up in shell history.
 */
class CreateAdminUser extends Command
{
    protected $signature = 'user:create-admin
                            {username : Login username}
                            {--name=Admin : First name}
                            {--last-name=System : Last name}
                            {--email= : Email address}';

    protected $description = 'Create an active admin user (password is prompted, hidden)';

    public function handle(): int
    {
        $password = $this->secret('Password (min 8, letters and numbers)');
        $confirmation = $this->secret('Confirm password');

        $data = [
            'username' => $this->argument('username'),
            'email' => $this->option('email') ?: $this->argument('username') . '@localhost',
            'password' => $password,
            'password_confirmation' => $confirmation,
        ];

        $validator = Validator::make($data, [
            'username' => ['required', 'string', 'max:100', 'unique:users,username'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::create([
            'username' => $data['username'],
            'email' => $data['email'],
            'name' => $this->option('name'),
            'last_name' => $this->option('last-name'),
            'password' => $password,
            'status' => 'active',
            'role_name' => User::ROLE_ADMIN,
            'username_verified_at' => now(),
        ]);

        $this->info("Admin '{$data['username']}' created.");

        return self::SUCCESS;
    }
}
