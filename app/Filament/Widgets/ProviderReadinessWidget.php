<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Identity\Permission;
use App\Domain\Operations\Services\ProviderReadinessService;
use App\Filament\Pages\ConfigurationManagement;
use Filament\Widgets\Widget;
use Throwable;

class ProviderReadinessWidget extends Widget
{
    protected static ?int $sort = 5;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.provider-readiness';

    protected int|string|array $columnSpan = 1;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can(Permission::ConfigManage->value);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        try {
            $providers = app(ProviderReadinessService::class)->evaluateAll();

            return [
                'providers' => $providers,
                'hasError' => false,
                'configUrl' => ConfigurationManagement::getUrl(),
            ];
        } catch (Throwable) {
            return [
                'providers' => [],
                'hasError' => true,
                'configUrl' => ConfigurationManagement::getUrl(),
            ];
        }
    }
}
