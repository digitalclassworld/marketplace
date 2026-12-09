<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class BackfillVisiblePasswords extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'users:backfill-visible-passwords {--limit=0 : Max users missing encrypted_password to inspect}';

    /**
     * The console command description.
     */
    protected $description = 'Backfill encrypted_password for users whose stored hash matches a known seeded/legacy default password';

    public function handle(): int
    {
        User::ensureAdminCredentialColumnsExist();

        $query = User::query()
            ->where(function ($q) {
                $q->whereNull('encrypted_password')
                  ->orWhere('encrypted_password', '');
            })
            ->whereNotNull('password')
            ->where('password', '!=', '')
            ->orderBy('id');

        $limit = (int) $this->option('limit');
        if ($limit > 0) {
            $query->limit($limit);
        }

        $checked = 0;
        $resolved = 0;

        $query->chunkById(100, function ($users) use (&$checked, &$resolved) {
            foreach ($users as $user) {
                $checked++;
                if ($user->resolveOrBackfillAdminVisiblePassword() !== null) {
                    $resolved++;
                }
            }
        });

        $this->info("Checked {$checked} user(s) missing encrypted_password; resolved & saved {$resolved} matching default/legacy password(s).");

        return self::SUCCESS;
    }
}
