<?php

namespace App\Filament\Resources;

use App\Enums\PayrollStatus;
use App\Filament\Concerns\ConfiguresAdminTable;
use App\Filament\Resources\PayrollResource\Pages;
use App\Filament\Resources\PayrollResource\RelationManagers;
use App\Models\Payroll;
use App\Support\Months;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PayrollResource extends Resource
{
    use ConfiguresAdminTable;

    protected static ?string $model = Payroll::class;

    protected static ?string $navigationIcon = 'heroicon-o-calculator';

    protected static ?string $navigationGroup = 'المرتبات';

    protected static ?string $navigationLabel = 'كشوف المرتبات';

    protected static ?string $modelLabel = 'كشف مرتبات';

    protected static ?string $pluralModelLabel = 'كشوف المرتبات';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('فترة الكشف')
                    ->description('لا يمكن تغيير السنة أو الشهر بعد إنشاء كشف المرتبات.')
                    ->icon('heroicon-o-calendar-days')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('year')
                            ->label('السنة')
                            ->numeric()
                            ->required()
                            ->default(now()->year)
                            ->minValue(2000)
                            ->maxValue(2100)
                            ->prefixIcon('heroicon-o-calendar')
                            ->disabledOn('edit'),
                        Forms\Components\Select::make('month')
                            ->label('الشهر')
                            ->options(Months::options())
                            ->default(now()->month)
                            ->required()
                            ->prefixIcon('heroicon-o-calendar-days')
                            ->disabledOn('edit'),
                    ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount('items')
            ->withSum('items', 'net_salary');
    }

    public static function table(Table $table): Table
    {
        return static::configureAdminTable($table)
            ->columns([
                Tables\Columns\TextColumn::make('year')
                    ->label('السنة')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('month')
                    ->label('الشهر')
                    ->formatStateUsing(fn ($state) => Months::options()[(int) $state] ?? $state)
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn ($state) => self::statusOf($state)?->getLabel() ?? $state)
                    ->color(fn ($state) => match (self::statusOf($state)) {
                        PayrollStatus::Approved => 'success',
                        default => 'warning',
                    }),
                Tables\Columns\TextColumn::make('items_count')
                    ->label('عدد الموظفين')
                    ->numeric()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('items_sum_net_salary')
                    ->label('إجمالي صافي الرواتب')
                    ->money('EGP')
                    ->alignEnd()
                    ->summarize(Sum::make()->money('EGP')->label('الإجمالي')),
                Tables\Columns\TextColumn::make('approved_at')
                    ->label('تاريخ الاعتماد')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('أُنشئ في')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('year')
                    ->label('السنة')
                    ->options(fn () => Payroll::query()->distinct()->orderByDesc('year')->pluck('year', 'year')->all()),
                Tables\Filters\SelectFilter::make('month')
                    ->label('الشهر')
                    ->options(Months::options()),
                Tables\Filters\SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(PayrollStatus::class),
            ])
            ->filtersFormColumns(2)
            ->emptyStateHeading('لا توجد كشوف مرتبات')
            ->emptyStateDescription('استخدم زر «توليد كشف المرتبات» لإنشاء أول كشف للشهر الحالي.')
            ->emptyStateIcon('heroicon-o-calculator')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('print')
                    ->label('طباعة')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->openUrlInNewTab()
                    ->url(fn (Payroll $record): string => route('admin.payrolls.print', ['payroll' => $record], false)),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (Payroll $record) => $record->status === PayrollStatus::Draft),
            ])
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('year')->orderByDesc('month'));
    }

    private static function statusOf(mixed $state): ?PayrollStatus
    {
        return $state instanceof PayrollStatus ? $state : PayrollStatus::tryFrom((string) $state);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPayrolls::route('/'),
            'edit' => Pages\EditPayroll::route('/{record}/edit'),
        ];
    }
}
