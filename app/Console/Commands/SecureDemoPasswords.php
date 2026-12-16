<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SecureDemoPasswords extends Command
{
    protected $signature = 'dokun:secure-demo-passwords';
    protected $description = 'Remplace les mots de passe de démonstration connus par des mots de passe aléatoires';

    public function handle(): int
    {
        $knownEmails = [
            'admin@dokun.bj',
            'alayejoseph1@gmail.com',
            'artisan1@dokun.bj', 'artisan2@dokun.bj', 'artisan3@dokun.bj', 'artisan4@dokun.bj',
            'artisan5@dokun.bj', 'artisan6@dokun.bj', 'artisan7@dokun.bj', 'artisan8@dokun.bj',
            'marie.dupont@email.com', 'jean.baptiste@email.com', 'sophia.rahman@email.com', 'antoine.lefevre@email.com',
            'jean.touriste@email.com', 'marie.visiteur@email.com', 'paul.explorer@email.com',
            'fatouma.guide@email.com', 'lucas.photo@email.com',
            'candidat.pending@email.com', 'candidat.approved@email.com', 'candidat.rejected@email.com',
            'guide.pending@email.com', 'institution.approved@email.com', 'partner.rejected@email.com',
        ];

        $knownPasswords = ['password', 'dokun2026', 'J-Admin'];
        $changed = [];

        User::whereIn('email', $knownEmails)->get()->each(function (User $user) use ($knownPasswords, &$changed) {
            foreach ($knownPasswords as $known) {
                if (Hash::check($known, $user->password)) {
                    $newPassword = Str::random(24);
                    $user->forceFill(['password' => bcrypt($newPassword)])->save();
                    $changed[] = [$user->email, $newPassword];
                    break;
                }
            }
        });

        if ($changed === []) {
            $this->info('Aucun mot de passe de démonstration connu trouvé.');
            return Command::SUCCESS;
        }

        $this->warn('Mots de passe de démonstration sécurisés. Notez-les puis définissez SECURE_DEMO_PASSWORDS=false.');
        $this->table(['Email', 'Nouveau mot de passe'], $changed);

        return Command::SUCCESS;
    }
}
