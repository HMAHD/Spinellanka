<?php

declare(strict_types=1);

namespace App\Filament\Resources\Offers\Deals;

use App\Domain\Audit\Services\AuditService;
use App\Domain\Booking\Enums\DealStatus;
use App\Domain\Booking\ServiceType;
use App\Domain\Identity\Permission;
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

                Section::make('Approved Fleet Media')
                    ->schema([
                        TextInput::make('image_path')
                            ->label('Approved Photo URL / Path')
                            ->maxLength(500)
                            ->nullable(),
                        TextInput::make('image_alt')
                            ->label('Image Alt Text')
                            ->maxLength(255)
                            ->nullable(),
                        TextInput::make('image_source')
                            ->label('Photo Attribution / Source')
                            ->maxLength(255)
                            ->nullable(),
                        TextInput::make('image_approver')
                            ->label('Approved By (Staff Name)')
                            ->maxLength(255)
                            ->nullable(),
                        DateTimePicker::make('image_approved_at')
                            ->label('Approval Timestamp')
                            ->nullable(),
                    ]),

                Section::make('Status & Publication')
                    ->schema([
                        Select::make('status')
                            ->options(DealStatus::class)
                            ->default(DealStatus::Draft->value)
                            ->required(),
                        Toggle::make('is_featured')
                            ->label('Feature on Homepage')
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
                EditAction::make(),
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
