<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Content\Services\StarterContentService;
use Illuminate\Console\Command;

class InstallStarterContentCommand extends Command
{
    protected $signature = 'spinellanka:install-starter-content';

    protected $description = 'Install or refresh production-safe generic starter packages and promotions (marked Sample until Owner verification)';

    public function handle(StarterContentService $starterContentService): int
    {
        $summary = $starterContentService->install();

        $this->info(sprintf(
            'Starter content synced safely: %d deals created (%d updated), %d promotions created (%d updated).',
            $summary['deals_created'],
            $summary['deals_updated'],
            $summary['promotions_created'],
            $summary['promotions_updated'],
        ));

        return self::SUCCESS;
    }
}
