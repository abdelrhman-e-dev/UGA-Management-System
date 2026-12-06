<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TrainingGroupResource\Pages;
use App\Models\TrainingGroup;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TrainingGroupResource extends Resource
{
    protected static ?string $model = TrainingGroup::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'الأكاديمية';

    protected static ?string $navigationLabel = 'المجموعات';

    protected static ?string $modelLabel = 'مجموعة';

    protected static ?string $pluralModelLabel = 'المجموعات';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('team_id')
                    ->label('الفريق')
                    ->relationship('team', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\Select::make('coach_id')
                    ->label('المدرب المسؤول')
                    ->relationship('coach', 'name')
                    ->searchable()
                    ->preload(),
                Forms\Components\TextInput::make('name')
                    ->label('اسم المجموعة')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('default_fee')
                    ->label('قيمة الاشتراك الافتراضية')
                    ->numeric()
                    ->required()
                    ->default(0)
                    ->suffix('ج.م'),
                Forms\Components\CheckboxList::make('days')
                    ->label('أيام التدريب')
                    ->options(self::dayOptions())
                    ->columns(4)
                    ->columnSpanFull(),
                Forms\Components\TimePicker::make('start_time')
                    ->label('وقت البداية')
                    ->seconds(false),
                Forms\Components\TimePicker::make('end_time')
                    ->label('وقت النهاية')
                    ->seconds(false),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount('players')
            ->withSum('subscriptions', 'required_amount')
            ->withSum('subscriptions', 'paid_amount')
            ->withSum('subscriptions', 'arrears_amount');
    }

    public static function table(Table $table): Table
    {
        $dayOptions = self::dayOptions();

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('team.name')
                    ->label('الفريق')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('المجموعة')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('coach.name')
                    ->label('المدرب')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('default_fee')
                    ->label('الاشتراك')
                    ->money('EGP')
                    ->sortable(),
                Tables\Columns\TextColumn::make('days')
                    ->label('الأيام')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn ($state) => is_string($state) ? ($dayOptions[$state] ?? $state) : $state)
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('start_time')
                    ->label('من')
                    ->time(),
                Tables\Columns\TextColumn::make('end_time')
                    ->label('إلى')
                    ->time(),
                Tables\Columns\TextColumn::make('players_count')
                    ->label('اللاعبون')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('subscriptions_sum_required_amount')
                    ->label('الإيراد المتوقع')
                    ->money('EGP')
                    ->placeholder('0'),
                Tables\Columns\TextColumn::make('subscriptions_sum_paid_amount')
                    ->label('المحصل')
                    ->money('EGP')
                    ->placeholder('0'),
                Tables\Columns\TextColumn::make('subscriptions_sum_arrears_amount')
                    ->label('المؤخرات')
                    ->money('EGP')
                    ->placeholder('0'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('team_id')
                    ->label('الفريق')
                    ->relationship('team', 'name'),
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
            ->defaultSort('name');
    }

    private static function dayOptions(): array
    {
        return [
            'sat' => 'السبت',
            'sun' => 'الأحد',
            'mon' => 'الاثنين',
            'tue' => 'الثلاثاء',
            'wed' => 'الأربعاء',
            'thu' => 'الخميس',
            'fri' => 'الجمعة',
        ];
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTrainingGroups::route('/'),
            'create' => Pages\CreateTrainingGroup::route('/create'),
            'edit' => Pages\EditTrainingGroup::route('/{record}/edit'),
        ];
    }
}
