<?php

namespace App\Filament\Resources;

use App\Enums\ExpenseCategory;
use App\Filament\Concerns\ConfiguresAdminTable;
use App\Filament\Resources\ExpenseResource\Pages;
use App\Models\Expense;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ExpenseResource extends Resource
{
    use ConfiguresAdminTable;

    protected static ?string $model = Expense::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-trending-down';

    protected static ?string $navigationGroup = 'الحسابات';

    protected static ?string $navigationLabel = 'المصروفات';

    protected static ?string $modelLabel = 'مصروف';

    protected static ?string $pluralModelLabel = 'المصروفات';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('بيانات المصروف')
                    ->description('حدّد نوع المصروف وقيمته والتاريخ المرتبط به.')
                    ->icon('heroicon-o-arrow-trending-down')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('category')
                            ->label('النوع')
                            ->options(ExpenseCategory::manualOptions())
                            ->default(ExpenseCategory::AcademyOps)
                            ->required()
                            ->live()
                            ->prefixIcon('heroicon-o-tag')
                            ->afterStateUpdated(fn (Set $set) => $set('staff_id', null)),
                        Forms\Components\TextInput::make('amount')
                            ->label('المبلغ')
                            ->numeric()
                            ->required()
                            ->minValue(0.01)
                            ->suffix('ج.م'),
                        Forms\Components\DatePicker::make('expense_date')
                            ->label('التاريخ')
                            ->required()
                            ->default(today())
                            ->prefixIcon('heroicon-o-calendar'),
                        Forms\Components\Select::make('staff_id')
                            ->label(fn (Get $get) => self::categoryOf($get('category')) === ExpenseCategory::Private
                                ? 'المدرب (اختياري)'
                                : 'الموظف (اختياري)')
                            ->relationship('staff', 'name')
                            ->searchable()
                            ->preload()
                            ->prefixIcon('heroicon-o-user')
                            ->visible(fn (Get $get) => in_array(self::categoryOf($get('category')), [ExpenseCategory::Advances, ExpenseCategory::Private], true)),
                    ]),
                Forms\Components\Section::make('الوصف')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        Forms\Components\Textarea::make('description')
                            ->label('الوصف')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('staff');
    }

    public static function table(Table $table): Table
    {
        return static::configureAdminTable($table)
            ->columns([
                Tables\Columns\TextColumn::make('category')
                    ->label('النوع')
                    ->badge()
                    ->formatStateUsing(fn ($state) => self::categoryOf($state)?->getLabel() ?? $state)
                    ->color(fn ($state) => match (self::categoryOf($state)) {
                        ExpenseCategory::AcademyOps => 'info',
                        ExpenseCategory::Cafeteria => 'warning',
                        ExpenseCategory::Salaries => 'success',
                        ExpenseCategory::Utilities => 'primary',
                        ExpenseCategory::Private => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('المبلغ')
                    ->money('EGP')
                    ->alignEnd()
                    ->sortable()
                    ->summarize(Sum::make()->money('EGP')->label('الإجمالي')),
                Tables\Columns\TextColumn::make('expense_date')
                    ->label('التاريخ')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('staff.name')
                    ->label('الموظف / المدرب')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('description')
                    ->label('الوصف')
                    ->limit(50)
                    ->wrap()
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('payroll_id')
                    ->label('من كشف المرتبات')
                    ->formatStateUsing(fn ($state) => $state ? 'نعم' : 'لا')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('أُنشئ في')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->label('النوع')
                    ->options(ExpenseCategory::class),
                Tables\Filters\SelectFilter::make('staff_id')
                    ->label('الموظف / المدرب')
                    ->relationship('staff', 'name')
                    ->searchable(),
                Tables\Filters\Filter::make('expense_date')
                    ->label('الفترة')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('من'),
                        Forms\Components\DatePicker::make('until')->label('إلى'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $query, $date) => $query->whereDate('expense_date', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $query, $date) => $query->whereDate('expense_date', '<=', $date));
                    }),
            ])
            ->filtersFormColumns(2)
            ->emptyStateHeading('لا توجد مصروفات')
            ->emptyStateDescription('سجّل أول مصروف لمتابعة مصروفات الأكاديمية.')
            ->emptyStateIcon('heroicon-o-arrow-trending-down')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(fn (Expense $record) => $record->payroll_id === null),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (Expense $record) => $record->payroll_id === null),
            ])
            ->defaultSort('expense_date', 'desc');
    }

    private static function categoryOf(mixed $state): ?ExpenseCategory
    {
        return $state instanceof ExpenseCategory ? $state : ExpenseCategory::tryFrom((string) $state);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExpenses::route('/'),
            'create' => Pages\CreateExpense::route('/create'),
            'edit' => Pages\EditExpense::route('/{record}/edit'),
        ];
    }
}
