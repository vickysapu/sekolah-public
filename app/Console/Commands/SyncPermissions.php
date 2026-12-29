<?php

namespace App\Console\Commands;

use App\Services\Roles\RoleService;
use Illuminate\Console\Command;

class SyncPermissions extends Command
{
    protected $signature = 'permissions:sync';

    protected $description = 'Mencatat permission baru ke database tanpa memberikannya ke role';

    public function handle(RoleService $roles): int
    {
        $new = $roles->syncPermissions();
        $this->info($new ? 'Permission baru: '.implode(', ', $new) : 'Tidak ada permission baru.');

        return self::SUCCESS;
    }
}
