<?php

declare(strict_types=1);

namespace App\Filament\Resources\Offers\Reviews;

use App\Domain\Booking\Enums\ReviewStatus;
use App\Domain\Booking\ServiceType;
use App\Domain\Identity\Permission;
use App\Domain\Offers\Services\ReviewService;
use App\Filament\Resources\Offers\Reviews\Pages\ManageReviews;
use App\Models\Review;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static UnitEnum|string|null $navigationGroup = 'Offers & Promotions';

    protected static ?int $navigationSort = 3;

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
                Section::make('Verified Trip Review')
                    ->schema([
                        Select::make('booking_id')
                            ->label('Completed Booking (Required for verified production trip)')
                            ->relationship('booking', 'reference')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Select::make('service_type')
                            ->options(ServiceType::class)
                            ->required(),
                        TextInput::make('traveler_name')
                            ->required()
                            ->maxLength(100),
                        FileUpload::make('avatar_path')
                            ->label('Traveler photo (with permission)')->disk('public')->directory('reviews')
                            ->visibility('public')->image()->preventFilePathTampering()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)
                            ->helperText('Only upload images approved for public display. JPEG, PNG or WebP, up to 5 MB.'),
                        TextInput::make('traveler_country')
                            ->label('Country Code (ISO-2)')
                            ->maxLength(2)
                            ->nullable(),
                        Select::make('rating')
                            ->options([
                                5 => '5 Stars — Excellent',
                                4 => '4 Stars — Very Good',
                                3 => '3 Stars — Average',
                                2 => '2 Stars — Disappointing',
                                1 => '1 Star — Poor',
                            ])
                            ->nullable(),
                        TextInput::make('title')
                            ->maxLength(120),
                        Textarea::make('review_text')
                            ->rows(4)
                            ->required(),
                    ]),

                Section::make('Moderation Decision')
                    ->schema([
                        Select::make('status')
                            ->options(ReviewStatus::class)
                            ->default(ReviewStatus::PendingModeration->value)
                            ->required(),
                        TextInput::make('display_order')
                            ->label('Display Order (Lower appears first)')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        Toggle::make('is_featured')
                            ->label('Feature review')
                            ->default(false),
                        Toggle::make('verified_trip')
                            ->label('Verified Completed Trip')
                            ->default(false),
                        Toggle::make('is_sample')
                            ->label('Sample Review (Blocked in production)')
                            ->default(false)
                            ->disabled(fn (): bool => app()->isProduction()),
                        Textarea::make('moderation_notes')
                            ->rows(2)
                            ->nullable(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('booking.reference')
                    ->label('Booking Ref')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('traveler_name')
                    ->searchable()
                    ->wrap()
                    ->sortable(),
                TextColumn::make('service_type')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('rating')
                    ->formatStateUsing(fn (?int $state): string => $state !== null ? str_repeat('★', $state) : 'Pending')
                    ->sortable(),
                TextColumn::make('title')
                    ->limit(25)
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('review_text')
                    ->limit(40)
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (ReviewStatus $state): string => match ($state) {
                        ReviewStatus::Published => 'success',
                        ReviewStatus::PendingModeration => 'warning',
                        ReviewStatus::Rejected => 'danger',
                    }),
                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('verified_trip')
                    ->label('Verified')
                    ->boolean(),
                IconColumn::make('is_sample')
                    ->label('Sample')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: false),
                TextColumn::make('display_order')
                    ->label('Order')
                    ->sortable(),
                TextColumn::make('submitted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('display_order', 'asc')
            ->filters([
                SelectFilter::make('status')
                    ->options(ReviewStatus::class),
                SelectFilter::make('service_type')
                    ->options(ServiceType::class),
            ])
            ->actions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('approve')
                        ->label('Approve & Publish')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->visible(fn (Review $record): bool => $record->status !== ReviewStatus::Published)
                        ->action(fn (Review $record) => app(ReviewService::class)->moderateReview(
                            review: $record,
                            status: ReviewStatus::Published,
                            isFeatured: $record->is_featured,
                            notes: $record->moderation_notes,
                            moderator: auth()->user()
                        )),

                    Action::make('unpublish')
                        ->label('Unpublish')
                        ->icon(Heroicon::OutlinedPauseCircle)
                        ->color('gray')
                        ->visible(fn (Review $record): bool => $record->status === ReviewStatus::Published)
                        ->action(fn (Review $record) => app(ReviewService::class)->moderateReview(
                            review: $record,
                            status: ReviewStatus::PendingModeration,
                            isFeatured: $record->is_featured,
                            notes: $record->moderation_notes,
                            moderator: auth()->user()
                        )),

                    Action::make('toggle_verified')
                        ->label(fn (Review $record): string => $record->verified_trip ? 'Mark Unverified' : 'Verify Review')
                        ->icon(Heroicon::OutlinedShieldCheck)
                        ->color('info')
                        ->action(fn (Review $record) => app(ReviewService::class)->verifyReview(
                            review: $record,
                            verified: ! $record->verified_trip,
                            moderator: auth()->user()
                        )),

                    Action::make('move_up')
                        ->label('Move Up')
                        ->icon(Heroicon::OutlinedArrowUp)
                        ->visible(fn (Review $record): bool => $record->display_order > 0)
                        ->action(fn (Review $record) => app(ReviewService::class)->updateDisplayOrder(
                            review: $record,
                            displayOrder: max(0, $record->display_order - 1),
                            moderator: auth()->user()
                        )),

                    Action::make('toggle_featured')
                        ->label(fn (Review $record): string => $record->is_featured ? 'Unfeature' : 'Feature review')
                        ->icon(Heroicon::OutlinedStar)
                        ->color('warning')
                        ->visible(fn (Review $record): bool => $record->status === ReviewStatus::Published)
                        ->action(fn (Review $record) => app(ReviewService::class)->moderateReview(
                            review: $record,
                            status: $record->status,
                            isFeatured: ! $record->is_featured,
                            notes: $record->moderation_notes,
                            moderator: auth()->user()
                        )),

                    Action::make('reject')
                        ->label('Reject')
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('danger')
                        ->visible(fn (Review $record): bool => $record->status !== ReviewStatus::Rejected)
                        ->action(fn (Review $record) => app(ReviewService::class)->moderateReview(
                            review: $record,
                            status: ReviewStatus::Rejected,
                            isFeatured: false,
                            notes: $record->moderation_notes,
                            moderator: auth()->user()
                        )),

                    DeleteAction::make(),
                ])->label('Actions'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageReviews::route('/'),
        ];
    }
}
