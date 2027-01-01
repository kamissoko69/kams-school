<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class PlatformAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('KAMSTECH_ADMIN_EMAIL');
        $password = env('KAMSTECH_ADMIN_PASSWORD');

        if (!$email || !$password || strlen($password) < 12) {
            throw new RuntimeException(
                'Configure KAMSTECH_ADMIN_EMAIL et un KAMSTECH_ADMIN_PASSWORD de 12 caractères minimum dans .env.'
            );
        }

        $user = User::firstOrNew(['email' => $email]);

        $user->name = 'Administrateur KAMSTECH';
        $user->password = Hash::make($password);
        $user->platform_role = 'platform_admin';
        $user->save();
    }
}
