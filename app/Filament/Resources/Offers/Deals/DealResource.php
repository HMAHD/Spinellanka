<?php

declare(strict_types=1);

namespace App\Filament\Resources\Offers\Deals;

use App\Domain\Audit\Services\AuditService;
use App\Domain\Booking\Enums\DealStatus;
use App\Domain\Booking\ServiceType;
use App\Domain\Identity\Permission;
use App\Filament\Concerns\PhotoField;
use App\Filament\Resources\Offers\Deals\Pages\ManageDeals;
use App\Models\Deal;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Image;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class DealResource extends Resource
{
    protected static ?string $model = Deal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static UnitEnum|string|null $navigationGroup = 'Offers & Promotions';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can(Permission::OffersManage->value) ?? false;
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canViewAny();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function preparePhoto(array $data): array
    {
        if (filled($data['deal_photo'] ?? null)) {
            $data['image_path'] = 'storage/'.$data['deal_photo'];
            $data['image_approver'] = auth()->user()->name;
            $data['image_approved_at'] = now();
        } elseif ($data['remove_photo'] ?? false) {
            foreach (['image_path', 'image_approver', 'image_approved_at', 'image_alt', 'image_source'] as $key) {
                $data[$key] = null;
            }
        }
        unset($data['deal_photo'], $data['remove_photo']);

        return $data;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Package Information')
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('slug')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Select::make('service_type')
                            ->options(ServiceType::class)
                            ->required(),
                        Textarea::make('summary')
                            ->rows(2)
                            ->required(),
                        Textarea::make('description_markdown')
                            ->label('Itinerary & Description (Markdown)')
                            ->rows(5)
                            ->required(),
                        KeyValue::make('preset_payload')
                            ->label('Service Criteria Preset (Key/Value)')
                            ->helperText('Defaults for destination, passenger_count, duration_days, etc.'),
                        Select::make('promotion_id')
                            ->label('Attached Promotion')
                            ->relationship('promotion', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                    ]),

                Section::make('Deal photo')
                    ->schema([
                        Image::make(
                            fn (?Deal $record) => asset(ltrim((string) $record?->image_path, '/')), 'Current deal photo'
                        )->imageHeight('10rem')->visible(fn (?Deal $record) => filled($record?->image_path)),
                        PhotoField::make('deal_photo', 'Upload or replace approved photo')
                            ->disk('public')->directory('deals')->visibility('public')
                            ->helperText('Saving approves the uploaded image for public use under your name. JPEG, PNG or WebP, up to 5 MB.'),
                        Toggle::make('remove_photo')->label('Remove current photo and use default artwork')
                            ->visible(fn (?Deal $record) => filled($record?->image_path)),
                        TextInput::make('image_alt')
                            ->label('Image Alt Text')->requiredWith('deal_photo')
                            ->maxLength(255)
                            ->nullable(),
                        TextInput::make('image_source')
                            ->label('Photo Attribution / Source')
                            ->maxLength(255)
                            ->nullable(),
                    ]),

                Section::make('Status & Publication')
                    ->schema([
                        Select::make('status')
                            ->options(DealStatus::class)
                            ->default(DealStatus::Draft->value)
                            ->required(),
                        Toggle::make('is_featured')
                            ->label('Feature this deal')
                            ->default(false),
                        TextInput::make('priority')
                            ->numeric()
                            ->default(0)
                            ->required(),
                        DateTimePicker::make('published_at')
                            ->label('Published At (Asia/Colombo)')
                            ->nullable(),
                        DateTimePicker::make('expires_at')
                            ->label('Expires At (Asia/Colombo)')
                            ->nullable(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->weight('bold'),
                TextColumn::make('service_type')
                    ->badge(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (DealStatus $state): string => match ($state) {
                        DealStatus::Published => 'success',
                        DealStatus::Draft => 'warning',
                        DealStatus::Archived => 'gray',
                    }),
                TextColumn::make('sample_state')
                    ->label('Origin')
                    ->getStateUsing(fn (Deal $record): string => $record->isSampleUnverified() ? 'Sample' : 'Verified')
                    ->badge()
                    ->color(fn (Deal $record): string => $record->isSampleUnverified() ? 'warning' : 'success'),
                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('priority')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('published_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('expires_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(DealStatus::class),
                SelectFilter::make('service_type')
                    ->options(ServiceType::class),
            ])
            ->actions([
                Action::make('verify_sample')
                    ->label('Verify & Publish')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->visible(fn (Deal $record): bool => $record->isSampleUnverified())
                    ->requiresConfirmation()
                    ->modalHeading('Mark Starter Package Verified')
                    ->modalDescription('Removes the public Sample badge and protects this package from starter-content refreshes.')
                    ->action(function (Deal $record, AuditService $auditService): void {
                        /** @var User|null $actor */
                        $actor = auth()->user();
                        $record->update([
                            'is_sample' => false,
                            'verified_at' => now(),
                            'verified_by_user_id' => $actor?->id,
                        ]);

                        $auditService->record(
                            action: 'deal.sample_verified',
                            actor: $actor,
                            summary: "Verified starter deal '{$record->title}' and removed Sample label",
                            auditable: $record
                        );

                        Notification::make()
                            ->title('Package verified')
                            ->success()
                            ->send();
                    }),
                EditAction::make()->mutateDataUsing(fn (array $data) => static::preparePhoto($data)),
                ActionGroup::make([
                    DeleteAction::make(),
                ])->label('More'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDeals::route('/'),
        ];
    }
}
