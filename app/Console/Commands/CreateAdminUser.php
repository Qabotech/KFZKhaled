<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Creates (or resets the password of) an admin user for /admin.
 * The password is always asked interactively so it never ends up in the
 * shell history.
 */
class CreateAdminUser extends Command
{
    protected $signature = 'admin:create {--name= : Anzeigename} {--email= : E-Mail-Adresse (Login)}';

    protected $description = 'Admin-Zugang für /admin anlegen oder Passwort zurücksetzen';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Name');
        $email = $this->option('email') ?: $this->ask('E-Mail-Adresse');
        $password = $this->secret('Passwort (mind. 12 Zeichen)');
        $confirmation = $this->secret('Passwort wiederholen');

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'password' => ['required', 'confirmed', Password::min(12)],
            ],
            [
                'password.confirmed' => 'Die Passwörter stimmen nicht überein.',
                'password.min' => 'Das Passwort muss mindestens 12 Zeichen lang sein.',
                'email.email' => 'Bitte eine gültige E-Mail-Adresse angeben.',
                '*.required' => 'Bitte alle Felder ausfüllen.',
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => $password]);

        $this->info($user->wasRecentlyCreated
            ? "Admin {$email} angelegt. Anmeldung unter ".url('/admin/login')
            : "Passwort für {$email} aktualisiert.");

        return self::SUCCESS;
    }
}
