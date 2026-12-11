<?php

namespace App\Filament\Resources;

use App\Enums\PlayerStatus;
use App\Filament\Concerns\ConfiguresAdminTable;
use App\Filament\Resources\PlayerResource\Pages;
use App\Models\Player;
use App\Support\DeletionGuard;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PlayerResource extends Resource
{
    use ConfiguresAdminTable;

    protected static ?string $model = Player::class;

    protected static ?string $navigationIcon = 'heroicon-o-user';

    protected static ?string $navigationGroup = 'الأكاديمية';

    protected static ?string $navigationLabel = 'اللاعبون';

    protected static ?string $modelLabel = 'لاعب';

    protected static ?string $pluralModelLabel = 'اللاعبون';

    protected static ?string $recordTitleAttribute = 'full_name';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('بيانات اللاعب')
                    ->description('البيانات الأساسية وحالة اللاعب داخل الأكاديمية.')
                    ->icon('heroicon-o-user')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('full_name')
                            ->label('اسم اللاعب')
                            ->required()
                            ->maxLength(255)
                            ->prefixIcon('heroicon-o-user'),
                        Forms\Components\TextInput::make('phone')
                            ->label('هاتف اللاعب')
                            ->tel()
                            ->maxLength(20)
                            ->prefixIcon('heroicon-o-phone'),
                        Forms\Components\Select::make('status')
                            ->label('الحالة')
                            ->options(PlayerStatus::class)
                            ->default(PlayerStatus::Active)
                            ->required()
                            ->prefixIcon('heroicon-o-signal'),
                    ]),
                Forms\Components\Section::make('بيانات ولي الأمر')
                    ->description('أرقام التواصل التي يمكن استخدامها عند الحاجة.')
                    ->icon('heroicon-o-phone')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('guardian_phone')
                            ->label('هاتف ولي الأمر')
                            ->tel()
                            ->required()
                            ->maxLength(20)
                            ->prefixIcon('heroicon-o-phone'),
                        Forms\Components\TextInput::make('guardian_phone_2')
                            ->label('هاتف ولي الأمر 2')
                            ->tel()
                            ->maxLength(20)
                            ->prefixIcon('heroicon-o-device-phone-mobile'),
                    ]),
                Forms\Components\Section::make('المجموعة التدريبية')
                    ->description('المجموعة التي يتبعها اللاعب حالياً.')
                    ->icon('heroicon-o-calendar-days')
                    ->schema([
                        Forms\Components\Select::make('training_group_id')
                            ->label('المجموعة')
                            ->relationship('trainingGroup', 'name')
                            ->searchable()
                            ->preload()
                            ->prefixIcon('heroicon-o-user-group'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return static::configureAdminTable($table)
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('الكود')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('full_name')
                    ->label('اسم اللاعب')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('phone')
                    ->label('الهاتف')
                    ->searchable()
                    ->copyable()
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('guardian_phone')
                    ->label('هاتف ولي الأمر')
                    ->searchable()
                    ->copyable()
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('guardian_phone_2')
                    ->label('هاتف ولي الأمر 2')
                    ->searchable()
                    ->copyable()
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('trainingGroup.name')
                    ->label('المجموعة')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('trainingGroup.team.name')
                    ->label('الفريق')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state instanceof PlayerStatus
                        ? $state->getLabel()
                        : (PlayerStatus::tryFrom((string) $state)?->getLabel() ?? $state))
                    ->color(function ($state) {
                        $status = $state instanceof PlayerStatus
                            ? $state
                            : PlayerStatus::tryFrom((string) $state);

                        return match ($status) {
                            PlayerStatus::Active => 'success',
                            PlayerStatus::Suspended => 'warning',
                            PlayerStatus::Expired => 'danger',
                            default => 'gray',
                        };
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ التسجيل')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('training_group_id')
                    ->label('المجموعة')
                    ->relationship('trainingGroup', 'name')
                    ->searchable(),
                Tables\Filters\SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(PlayerStatus::class),
            ])
            ->filtersFormColumns(2)
            ->emptyStateHeading('لا يوجد لاعبون بعد')
            ->emptyStateDescription('أضف أول لاعب لبدء إدارة المجموعات والاشتراكات.')
            ->emptyStateIcon('heroicon-o-user-plus')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                DeletionGuard::configureDeleteAction(Tables\Actions\DeleteAction::make())
                    ->modalHeading('حذف اللاعب')
                    ->modalDescription('هل أنت متأكد من حذف هذا اللاعب؟ لا يمكن التراجع عن هذا الإجراء.')
                    ->modalSubmitActionLabel('نعم، احذف')
                    ->successNotificationTitle('تم حذف اللاعب'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    DeletionGuard::configureBulkDeleteAction(Tables\Actions\DeleteBulkAction::make())
                        ->modalHeading('حذف اللاعبين المحددين')
                        ->modalDescription('هل أنت متأكد من حذف اللاعبين المحددين؟ لا يمكن التراجع عن هذا الإجراء.')
                        ->modalSubmitActionLabel('نعم، احذف')
                        ->successNotificationTitle('تم حذف اللاعبين المحددين'),
                ]),
            ])
            ->defaultSort('full_name');
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'full_name', 'phone', 'guardian_phone', 'guardian_phone_2'];
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPlayers::route('/'),
            'create' => Pages\CreatePlayer::route('/create'),
            'edit' => Pages\EditPlayer::route('/{record}/edit'),
        ];
    }
}
