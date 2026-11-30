<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use InvalidArgumentException;

class StaffUserSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'owner' => ['OWNER_NAME', 'OWNER_EMAIL', 'OWNER_PASSWORD'],
            'warden' => ['WARDEN_NAME', 'WARDEN_EMAIL', 'WARDEN_PASSWORD'],
        ] as $role => [$nameKey, $emailKey, $passwordKey]) {
            $name = env($nameKey);
            $email = env($emailKey);
            $password = env($passwordKey);

            if (! $name && ! $email && ! $password) {
                continue;
            }

            if (! $name || ! $email || ! $password || strlen($password) < 12) {
                throw new InvalidArgumentException("Lengkapi {$nameKey}, {$emailKey}, dan {$passwordKey}; kata sandi minimal 12 karakter.");
            }

            User::updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => $password, 'role' => $role, 'is_active' => true],
            );
        }
    }
}
