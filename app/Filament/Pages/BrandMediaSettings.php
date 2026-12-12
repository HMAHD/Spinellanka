<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Identity\Permission;
use App\Domain\Identity\Role;
use App\Domain\Media\BrandMediaRegistry;
use App\Domain\Media\Services\BrandMediaService;
use App\Domain\Settings\Services\SiteSettingsService;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Throwable;
use UnitEnum;

class BrandMediaSettings extends Page
{
    protected string $view = 'filament.pages.brand-media-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static UnitEnum|string|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Brand & Managed Media';

    protected static ?string $title = 'Brand & Managed Media';

    protected static ?int $navigationSort = 92;

    /** @var array<string, mixed>|null */
    public ?array $contactData = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->is_active
            && $user->hasRole(Role::OwnerAdmin->value)
            && $user->can(Permission::ConfigManage->value);
    }

    public function mount(SiteSettingsService $settings): void
    {
        $this->getSchema('contactForm')?->fill([
            'whatsapp' => $settings->get('contact.whatsapp'),
            'phone' => $settings->get('contact.phone'),
            'email' => $settings->get('contact.email'),
            'address' => $settings->get('contact.address'),
            'hours' => $settings->get('contact.hours'),
            'sltda_registration' => $settings->get('contact.sltda_registration', 'SLTDA/SQA/PRO/TA/01174'),
            'company_registration' => $settings->get('contact.company_registration', 'PV00302197'),
        ]);
    }

    public function contactForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Public Contact, Support & Registration Details')
                    ->description('Displayed across Contact, Footer, and Booking guidance pages once configured by the Owner.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('whatsapp')
                            ->label('Support WhatsApp Number')
                            ->tel()
                            ->maxLength(64),
                        TextInput::make('phone')
                            ->label('Operations Telephone')
                            ->tel()
                            ->maxLength(64),
                        TextInput::make('email')
                            ->label('Support Email')
                            ->email()
                            ->maxLength(120),
                        TextInput::make('hours')
                            ->label('Operating Hours (Asia/Colombo)')
                            ->maxLength(120),
                        TextInput::make('sltda_registration')
                            ->label('SLTDA Registration')
                            ->maxLength(80),
                        TextInput::make('company_registration')
                            ->label('Company Registration')
                            ->maxLength(80),
                        TextInput::make('address')
                            ->label('Operations Address')
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
            ])
            ->statePath('contactData');
    }

    public function getDefaultTestingSchemaName(): string
    {
        return 'contactForm';
    }

    public function saveContactInfo(SiteSettingsService $settings): void
    {
        $actor = $this->authorizeOwner();
        $data = $this->getSchema('contactForm')?->getState() ?? [];

        $settings->saveGroup('contact', [
            'contact.whatsapp' => $data['whatsapp'] ?? null,
            'contact.phone' => $data['phone'] ?? null,
            'contact.email' => $data['email'] ?? null,
            'contact.address' => $data['address'] ?? null,
            'contact.hours' => $data['hours'] ?? null,
            'contact.sltda_registration' => $data['sltda_registration'] ?? null,
            'contact.company_registration' => $data['company_registration'] ?? null,
        ], $actor, 'contact.updated');

        Notification::make()
            ->title('Contact details updated')
            ->success()
            ->send();
    }

    public function restoreDefaultAction(): Action
    {
        return Action::make('restoreDefault')
            ->label('Restore Default')
            ->color('gray')
            ->size('sm')
            ->requiresConfirmation()
            ->modalHeading('Restore Approved Default Asset')
            ->modalDescription('Removes your uploaded file from storage and restores Spinellanka\'s bundled fallback image.')
            ->action(function (array $arguments, BrandMediaService $mediaService): void {
                $actor = $this->authorizeOwner();
                $slot = (string) ($arguments['slot'] ?? '');
                $mediaService->restoreDefault($slot, $actor);

                Notification::make()
                    ->title('Restored default asset')
                    ->body("Slot '{$slot}' reverted cleanly.")
                    ->success()
                    ->send();
            });
    }

    public function replaceSlotAction(): Action
    {
        return Action::make('replaceSlot')
            ->label('Replace Asset')
            ->color('primary')
            ->size('sm')
            ->modalHeading(fn (array $arguments): string => 'Replace Media: '.(string) ($arguments['label'] ?? 'Brand Asset'))
            ->form(function (array $arguments): array {
                $slot = (string) ($arguments['slot'] ?? 'hero.home');
                $def = BrandMediaRegistry::getSlot($slot);
                $current = app(BrandMediaService::class)->resolve($slot);
                $accepted = ['image/jpeg', 'image/png', 'image/webp'];
                if ($def['allow_svg']) {
                    $accepted[] = 'image/svg+xml';
                }

                return [
                    FileUpload::make('asset_file')
                        ->label('Upload Replacement Image')
                        ->disk('public')
                        ->directory('brand-media/_staging')
                        ->acceptedFileTypes($accepted)
                        ->maxSize((int) $def['max_kb'])
                        ->required(),
                    TextInput::make('alt_text')
                        ->label('Accessible Alt Text')
                        ->default($current['alt'])
                        ->required()
                        ->maxLength(255),
                    TextInput::make('source_credit')
                        ->label('Source / Photographer Credit')
                        ->default($current['source_credit'] ?? '')
                        ->maxLength(255),
                    TextInput::make('license_name')
                        ->label('Licence')
                        ->default($current['license_name'] ?? '')
                        ->maxLength(120),
                ];
            })
            ->action(function (array $data, array $arguments, BrandMediaService $mediaService): void {
                $actor = $this->authorizeOwner();
                $slot = (string) ($arguments['slot'] ?? '');
                $file = $data['asset_file'] ?? null;

                if (! is_string($file) && ! $file) {
                    Notification::make()->title('No image uploaded')->danger()->send();

                    return;
                }

                try {
                    $mediaService->replaceSlot($slot, $file, [
                        'alt_text' => $data['alt_text'] ?? null,
                        'source_credit' => $data['source_credit'] ?? null,
                        'license_name' => $data['license_name'] ?? null,
                    ], $actor);

                    Notification::make()
                        ->title('Media updated & derivatives generated')
                        ->success()
                        ->send();
                } catch (Throwable $e) {
                    Notification::make()
                        ->title('Media validation failed')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        $resolved = app(BrandMediaService::class)->resolveAll();

        $groups = [
            'Brand Identity & Icons' => [],
            'Homepage & Service Heroes' => [],
            'Default Deal Card Artwork' => [],
            'Package Card Artwork' => [],
            'Destination Tiles' => [],
        ];

        foreach ($resolved as $item) {
            match ($item['category']) {
                'brand' => $groups['Brand Identity & Icons'][] = $item,
                'hero', 'service' => $groups['Homepage & Service Heroes'][] = $item,
                'deal' => $groups['Default Deal Card Artwork'][] = $item,
                'package' => $groups['Package Card Artwork'][] = $item,
                'destination' => $groups['Destination Tiles'][] = $item,
                default => null,
            };
        }

        return [
            'mediaGroups' => $groups,
        ];
    }

    protected function authorizeOwner(): User
    {
        $actor = auth()->user();
        if (! $actor instanceof User || ! $actor->is_active || ! $actor->hasRole(Role::OwnerAdmin->value) || ! $actor->can(Permission::ConfigManage->value)) {
            abort(403);
        }

        return $actor;
    }
}
