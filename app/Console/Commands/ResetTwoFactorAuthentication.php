<?php

namespace App\Console\Commands;

use App\Models\AccessLog;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Clears the two-factor authentication of a user who lost the authenticator app
 * and the recovery codes. At the next login the panel asks to set it up again.
 * The reset is written to the access log.
 */
class ResetTwoFactorAuthentication extends Command
{
    protected $signature = 'gestionale:reset-2fa {email} {--force : Non chiede conferma}';

    protected $description = "Azzera l'autenticazione a due fattori di un utente: al prossimo accesso dovrà riconfigurarla.";

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('Nessun utente con questa email.');

            return self::FAILURE;
        }

        if (blank($user->app_authentication_secret)) {
            $this->info("{$user->email} non ha l'autenticazione a due fattori attiva: al prossimo accesso gli verrà chiesto di configurarla.");

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Azzerare l'autenticazione a due fattori di {$user->email}?", true)) {
            $this->warn('Annullato.');

            return self::FAILURE;
        }

        $user->forceFill([
            'app_authentication_secret' => null,
            'app_authentication_recovery_codes' => null,
        ])->save();

        AccessLog::record('two_factor_reset', $user, ['via' => 'console'], $user->id);

        $this->info("Autenticazione a due fattori azzerata per {$user->email}.");
        $this->line('Al prossimo accesso a /gestionale: email e password, poi scansiona il nuovo QR code e salva i nuovi codici di recupero.');

        return self::SUCCESS;
    }
}
