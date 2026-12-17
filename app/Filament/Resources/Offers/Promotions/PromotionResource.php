<?php

declare(strict_types=1);

namespace App\Filament\Resources\Offers\Promotions;

use App\Domain\Audit\Services\AuditService;
use App\Domain\Booking\Enums\PromotionDiscountType;
use App\Domain\Booking\Enums\PromotionScope;
use App\Domain\Booking\Enums\PromotionStatus;
use App\Domain\Booking\ServiceType;
use App\Domain\Identity\Permission;
use App\Filament\Resources\Offers\Promotions\Pages\ManagePromotions;
use App\Models\Promotion;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class PromotionResource extends Resource
{
    protected static ?string $model = Promotion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static UnitEnum|string|null $navigationGroup = 'Offers & Promotions';

    protected static ?int $navigationSort = 2;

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
                Section::make('Promotion Details')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        FileUpload::make('artwork_path')
                            ->label('Promotion artwork')->disk('public')->directory('promotions')
                            ->visibility('public')->image()->preventFilePathTampering()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)
                            ->helperText('Only upload images approved for public display. JPEG, PNG or WebP, up to 5 MB.'),
                        TextInput::make('code')
                            ->label('Promo Code (Optional)')
                            ->unique(ignoreRecord: true)
                            ->maxLength(64),
                        Textarea::make('explanation')
                            ->rows(2)
                            ->required()
                            ->helperText('Clear explanation for staff and guest statements.'),
                    ]),

                Section::make('Scope & Precedence')
                    ->description('Scope hierarchy: Deal > Service > Global. Highest priority wins within scope.')
                    ->schema([
                        Select::make('scope')
                            ->options(PromotionScope::class)
                            ->default(PromotionScope::Global->value)
                            ->required(),
                        Select::make('service_type')
                            ->options(ServiceType::class)
                            ->nullable(),
                        Select::make('deal_id')
                            ->relationship('deal', 'title')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        TextInput::make('priority')
                            ->numeric()
                            ->default(0)
                            ->required()
                            ->helperText('Tie-breaker priority. Multiple equal-priority active promos trigger unpromoted fallback.'),
                    ]),

                Section::make('Discount Terms & Validity')
                    ->schema([
                        Select::make('discount_type')
                            ->options(PromotionDiscountType::class)
                            ->required(),
                        TextInput::make('discount_value')
                            ->numeric()
                            ->required()
                            ->helperText('Minor units for fixed (e.g. 1500 = $15.00) or basis points for percentage (e.g. 1500 = 15.00%). Capped at service subtotal.'),
                        Select::make('currency')
                            ->options([
                                'USD' => 'USD',
                                'LKR' => 'LKR',
                                'EUR' => 'EUR',
                                'GBP' => 'GBP',
                            ])
                            ->default('USD'),
                        Select::make('status')
                            ->options(PromotionStatus::class)
                            ->default(PromotionStatus::Draft->value)
                            ->required(),
                        DateTimePicker::make('starts_at')
                            ->label('Starts At (Asia/Colombo)')
                            ->nullable(),
                        DateTimePicker::make('ends_at')
                            ->label('Ends At (Asia/Colombo)')
                            ->nullable(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->weight('bold'),
                TextColumn::make('discount_summary')
                    ->label('Value')
                    ->getStateUsing(fn (Promotion $record): string => $record->discount_type === PromotionDiscountType::PercentageBasisPoints
                        ? number_format($record->discount_value / 100, 1).'%'
                        : sprintf('%s %.2f', $record->currency ?: 'USD', $record->discount_value / 100)),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (PromotionStatus $state): string => match ($state) {
                        PromotionStatus::Active => 'success',
                        PromotionStatus::Draft => 'warning',
                        PromotionStatus::Archived => 'gray',
                    }),
                TextColumn::make('sample_state')
                    ->label('Origin')
                    ->getStateUsing(fn (Promotion $record): string => $record->isSampleUnverified() ? 'Sample' : 'Verified')
                    ->badge()
                    ->color(fn (Promotion $record): string => $record->isSampleUnverified() ? 'warning' : 'success'),
                TextColumn::make('code')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('scope')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('discount_type')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('discount_value')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('priority')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('starts_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('ends_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(PromotionStatus::class),
            ])
            ->actions([
                Action::make('verify_sample')
                    ->label('Verify Offer')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->visible(fn (Promotion $record): bool => $record->isSampleUnverified())
                    ->requiresConfirmation()
                    ->modalHeading('Mark Sample Promotion Verified')
                    ->modalDescription('Removes the Sample label and enables this promotion in live checkout calculation.')
                    ->action(function (Promotion $record, AuditService $auditService): void {
                        /** @var User|null $actor */
                        $actor = auth()->user();
                        $record->update([
                            'is_sample' => false,
                            'verified_at' => now(),
                            'verified_by_user_id' => $actor?->id,
                        ]);

                        $auditService->record(
                            action: 'promotion.sample_verified',
                            actor: $actor,
                            summary: "Verified starter promotion '{$record->name}'",
                            auditable: $record
                        );

                        Notification::make()
                            ->title('Promotion verified')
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
            'index' => ManagePromotions::route('/'),
        ];
    }
}
