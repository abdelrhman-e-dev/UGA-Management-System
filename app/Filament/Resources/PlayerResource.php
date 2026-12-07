<?php

namespace App\Filament\Resources;

use App\Enums\PlayerStatus;
use App\Filament\Resources\PlayerResource\Pages;
use App\Models\Player;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PlayerResource extends Resource
{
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
            ->columns(2)
            ->schema([
                Forms\Components\TextInput::make('full_name')
                    ->label('اسم اللاعب')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('phone')
                    ->label('هاتف اللاعب')
                    ->tel()
                    ->maxLength(20),
                Forms\Components\TextInput::make('guardian_phone')
                    ->label('هاتف ولي الأمر')
                    ->tel()
                    ->required()
                    ->maxLength(20),
                Forms\Components\TextInput::make('guardian_phone_2')
                    ->label('هاتف ولي الأمر 2')
                    ->tel()
                    ->maxLength(20),
                Forms\Components\Select::make('training_group_id')
                    ->label('المجموعة')
                    ->relationship('trainingGroup', 'name')
                    ->searchable()
                    ->preload(),
                Forms\Components\Select::make('status')
                    ->label('الحالة')
                    ->options(PlayerStatus::class)
                    ->default(PlayerStatus::Active)
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('الكود')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('full_name')
                    ->label('اسم اللاعب')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label('الهاتف')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('guardian_phone')
                    ->label('هاتف ولي الأمر')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('guardian_phone_2')
                    ->label('هاتف ولي الأمر 2')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('trainingGroup.name')
                    ->label('المجموعة')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('trainingGroup.team.name')
                    ->label('الفريق')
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
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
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
