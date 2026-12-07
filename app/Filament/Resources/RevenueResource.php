<?php

namespace App\Filament\Resources;

use App\Enums\RevenueType;
use App\Filament\Resources\RevenueResource\Pages;
use App\Models\Revenue;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RevenueResource extends Resource
{
    protected static ?string $model = Revenue::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-trending-up';

    protected static ?string $navigationGroup = 'الحسابات';

    protected static ?string $navigationLabel = 'الإيرادات';

    protected static ?string $modelLabel = 'إيراد';

    protected static ?string $pluralModelLabel = 'الإيرادات';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->columns(2)
            ->schema([
                Forms\Components\Select::make('type')
                    ->label('النوع')
                    ->options(RevenueType::class)
                    ->default(RevenueType::Other)
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('player_id', null)),
                Forms\Components\Select::make('player_id')
                    ->label('اللاعب (اختياري)')
                    ->relationship('player', 'full_name')
                    ->searchable()
                    ->preload()
                    ->visible(fn (Get $get) => self::typeOf($get('type')) === RevenueType::Private),
                Forms\Components\TextInput::make('amount')
                    ->label('المبلغ')
                    ->numeric()
                    ->required()
                    ->minValue(0.01)
                    ->suffix('ج.م'),
                Forms\Components\DatePicker::make('revenue_date')
                    ->label('التاريخ')
                    ->required()
                    ->default(today()),
                Forms\Components\Textarea::make('notes')
                    ->label('ملاحظات')
                    ->columnSpanFull(),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('player');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('type')
                    ->label('النوع')
                    ->badge()
                    ->formatStateUsing(fn ($state) => self::typeOf($state)?->getLabel() ?? $state)
                    ->color(fn ($state) => match (self::typeOf($state)) {
                        RevenueType::Private => 'info',
                        RevenueType::Cafeteria => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('player.full_name')
                    ->label('اللاعب')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('المبلغ')
                    ->money('EGP')
                    ->sortable()
                    ->summarize(Sum::make()->money('EGP')->label('الإجمالي')),
                Tables\Columns\TextColumn::make('revenue_date')
                    ->label('التاريخ')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('notes')
                    ->label('ملاحظات')
                    ->limit(50)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('أُنشئ في')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('النوع')
                    ->options(RevenueType::class),
                Tables\Filters\SelectFilter::make('player_id')
                    ->label('اللاعب')
                    ->relationship('player', 'full_name')
                    ->searchable(),
                Tables\Filters\Filter::make('revenue_date')
                    ->label('الفترة')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('من'),
                        Forms\Components\DatePicker::make('until')->label('إلى'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $query, $date) => $query->whereDate('revenue_date', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $query, $date) => $query->whereDate('revenue_date', '<=', $date));
                    }),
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
            ->defaultSort('revenue_date', 'desc');
    }

    private static function typeOf(mixed $state): ?RevenueType
    {
        return $state instanceof RevenueType ? $state : RevenueType::tryFrom((string) $state);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRevenues::route('/'),
            'create' => Pages\CreateRevenue::route('/create'),
            'edit' => Pages\EditRevenue::route('/{record}/edit'),
        ];
    }
}
