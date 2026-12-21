<?php

namespace App\Filament\Resources;

use App\Enums\PaymentMethod;
use App\Enums\RevenueType;
use App\Filament\Concerns\ConfiguresAdminTable;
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
    use ConfiguresAdminTable;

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
            ->schema([
                Forms\Components\Section::make('بيانات الإيراد')
                    ->description('سجّل نوع الإيراد وقيمته والتاريخ المرتبط به.')
                    ->icon('heroicon-o-arrow-trending-up')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('type')
                            ->label('النوع')
                            ->options(RevenueType::class)
                            ->default(RevenueType::Other)
                            ->required()
                            ->live()
                            ->prefixIcon('heroicon-o-tag')
                            ->afterStateUpdated(fn (Set $set) => $set('player_id', null)),
                        Forms\Components\Select::make('player_id')
                            ->label('اللاعب (اختياري)')
                            ->relationship('player', 'full_name')
                            ->searchable()
                            ->preload()
                            ->prefixIcon('heroicon-o-user')
                            ->visible(fn (Get $get) => self::typeOf($get('type')) === RevenueType::Private),
                        Forms\Components\TextInput::make('amount')
                            ->label('المبلغ')
                            ->numeric()
                            ->required()
                            ->minValue(0.01)
                            ->suffix('ج.م'),
                        Forms\Components\Select::make('payment_method')
                            ->label('طريقة الدفع')
                            ->options(PaymentMethod::class)
                            ->default(PaymentMethod::Cash)
                            ->required()
                            ->prefixIcon('heroicon-o-credit-card'),
                        Forms\Components\DatePicker::make('revenue_date')
                            ->label('التاريخ')
                            ->required()
                            ->default(today())
                            ->prefixIcon('heroicon-o-calendar'),
                    ]),
                Forms\Components\Section::make('ملاحظات')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('ملاحظات')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('player');
    }

    public static function table(Table $table): Table
    {
        return static::configureAdminTable($table)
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
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('المبلغ')
                    ->money('EGP')
                    ->alignEnd()
                    ->sortable()
                    ->summarize(Sum::make()->money('EGP')->label('الإجمالي')),
                Tables\Columns\TextColumn::make('payment_method')
                    ->label('طريقة الدفع')
                    ->badge()
                    ->formatStateUsing(fn ($state) => self::methodOf($state)?->getLabel() ?? $state)
                    ->color(fn ($state) => self::methodOf($state) === PaymentMethod::InstaPay ? 'info' : 'success'),
                Tables\Columns\TextColumn::make('revenue_date')
                    ->label('التاريخ')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('notes')
                    ->label('ملاحظات')
                    ->limit(50)
                    ->wrap()
                    ->placeholder('—')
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
                Tables\Filters\SelectFilter::make('payment_method')
                    ->label('طريقة الدفع')
                    ->options(PaymentMethod::class),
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
            ->filtersFormColumns(2)
            ->emptyStateHeading('لا توجد إيرادات')
            ->emptyStateDescription('سجّل أول إيراد لمتابعة الإيرادات الشهرية.')
            ->emptyStateIcon('heroicon-o-arrow-trending-up')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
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

    private static function methodOf(mixed $state): ?PaymentMethod
    {
        return $state instanceof PaymentMethod ? $state : PaymentMethod::tryFrom((string) $state);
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
