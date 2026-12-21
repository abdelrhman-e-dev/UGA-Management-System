<?php

namespace App\Filament\Resources\SubscriptionResource\RelationManagers;

use App\Enums\PaymentMethod;
use App\Filament\Concerns\ConfiguresAdminTable;
use App\Services\SubscriptionService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    use ConfiguresAdminTable;

    protected static string $relationship = 'payments';

    protected static ?string $title = 'المدفوعات';

    protected static ?string $modelLabel = 'دفعة';

    protected static ?string $pluralModelLabel = 'المدفوعات';

    protected static bool $isLazy = false;

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('بيانات الدفعة')
                    ->description('سيتم تحديث إجمالي المدفوع والمتأخرات تلقائياً بعد الحفظ.')
                    ->icon('heroicon-o-banknotes')
                    ->columns(2)
                    ->schema([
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
                        Forms\Components\DatePicker::make('paid_at')
                            ->label('تاريخ السداد')
                            ->required()
                            ->default(now())
                            ->prefixIcon('heroicon-o-calendar')
                            ->helperText('تُحتسب الدفعة على شهر الاشتراك الحالي وليس على تاريخ السداد.'),
                        Forms\Components\Textarea::make('notes')
                            ->label('ملاحظات')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return static::configureAdminTable($table)
            ->recordTitleAttribute('amount')
            ->columns([
                Tables\Columns\TextColumn::make('amount')
                    ->label('المبلغ')
                    ->money('EGP')
                    ->alignEnd()
                    ->sortable(),
                Tables\Columns\TextColumn::make('payment_method')
                    ->label('طريقة الدفع')
                    ->badge()
                    ->formatStateUsing(fn ($state) => self::methodOf($state)?->getLabel() ?? $state)
                    ->color(fn ($state) => self::methodOf($state) === PaymentMethod::InstaPay ? 'info' : 'success'),
                Tables\Columns\TextColumn::make('paid_at')
                    ->label('تاريخ السداد')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('notes')
                    ->label('ملاحظات')
                    ->limit(50)
                    ->wrap()
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ الإدخال')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('paid_at', 'desc')
            ->emptyStateHeading('لا توجد مدفوعات')
            ->emptyStateDescription('أضف أول دفعة لتحديث رصيد الاشتراك والمتأخرات.')
            ->emptyStateIcon('heroicon-o-banknotes')
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->after(fn () => $this->recalculate()),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->after(fn () => $this->recalculate()),
                Tables\Actions\DeleteAction::make()
                    ->after(fn () => $this->recalculate()),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->after(fn () => $this->recalculate()),
                ]),
            ]);
    }

    private function recalculate(): void
    {
        app(SubscriptionService::class)->syncTotals($this->getOwnerRecord());
    }

    private static function methodOf(mixed $state): ?PaymentMethod
    {
        return $state instanceof PaymentMethod ? $state : PaymentMethod::tryFrom((string) $state);
    }
}
