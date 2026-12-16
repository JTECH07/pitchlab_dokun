<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SyncAdmin extends Command
{
    protected $signature = 'dokun:sync-admin';
    protected $description = 'Crée ou met à jour le compte admin depuis ADMIN_EMAIL / ADMIN_PASSWORD';

    public function handle(): int
    {
        $email = config('dokun.admin_email');
        $password = config('dokun.admin_password');

        if (! $email || ! $password) {
            $this->warn('ADMIN_EMAIL / ADMIN_PASSWORD non définis : compte admin inchangé.');
            return Command::SUCCESS;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->name = config('dokun.admin_name', 'Admin ƉƆKUN');
        $user->role = 'admin';
        $user->email_verified_at = $user->email_verified_at ?? now();

        if (! $user->exists || ! Hash::check($password, $user->password)) {
            $user->password = bcrypt($password);
        }

        $user->save();

        $this->info("Compte admin synchronisé : {$email}");

        return Command::SUCCESS;
    }
}
