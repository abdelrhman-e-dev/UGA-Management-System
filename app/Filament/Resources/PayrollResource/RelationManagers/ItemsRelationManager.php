<?php

namespace App\Filament\Resources\PayrollResource\RelationManagers;

use App\Enums\PayrollStatus;
use App\Filament\Concerns\ConfiguresAdminTable;
use App\Models\PayrollItem;
use App\Services\PayrollService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    use ConfiguresAdminTable;

    protected static string $relationship = 'items';

    protected static ?string $title = 'بنود المرتبات';

    protected static bool $isLazy = false;

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('بيانات الموظف والحضور')
                    ->description('يُحسب الغياب تلقائياً من أيام الشهر وأيام الحضور.')
                    ->icon('heroicon-o-user')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('staff_id')
                            ->label('الموظف')
                            ->relationship('staff', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->prefixIcon('heroicon-o-user'),
                        Forms\Components\TextInput::make('base_salary')
                            ->label('الراتب الأساسي')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->default(0)
                            ->suffix('ج.م')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateAbsence($get, $set)),
                        Forms\Components\TextInput::make('month_days')
                            ->label('أيام الشهر')
                            ->numeric()
                            ->default(30)
                            ->minValue(1)
                            ->maxValue(31)
                            ->helperText('عدد أيام الشهر المستخدم في حساب الغياب')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                $set('absence_days', app(PayrollService::class)->absenceDays((int) $state, (int) $get('attended_days')));
                                self::recalculateAbsence($get, $set);
                            }),
                        Forms\Components\TextInput::make('attended_days')
                            ->label('أيام الحضور')
                            ->numeric()
                            ->default(30)
                            ->minValue(0)
                            ->maxValue(31)
                            ->helperText('يُحسب الغياب تلقائياً = أيام الشهر - أيام الحضور')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                $set('absence_days', app(PayrollService::class)->absenceDays((int) $get('month_days'), (int) $state));
                                self::recalculateAbsence($get, $set);
                            }),
                        Forms\Components\TextInput::make('absence_days')
                            ->label('أيام الغياب')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->maxValue(31)
                            ->helperText('يمكن تعديله يدوياً')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateAbsence($get, $set)),
                    ]),
                Forms\Components\Section::make('الإضافات')
                    ->icon('heroicon-o-plus-circle')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('bonus')
                            ->label('المكافآت')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->suffix('ج.م')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateNet($get, $set)),
                        Forms\Components\TextInput::make('other_additions')
                            ->label('إضافي آخر')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->suffix('ج.م')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateNet($get, $set)),
                    ]),
                Forms\Components\Section::make('الخصومات')
                    ->icon('heroicon-o-minus-circle')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('advances')
                            ->label('السلف')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->suffix('ج.م')
                            ->disabled(fn (?PayrollItem $record): bool => (bool) $record?->advances_auto)
                            ->dehydrated(fn (?PayrollItem $record): bool => ! $record?->advances_auto)
                            ->helperText(fn (?PayrollItem $record): string => $record?->advances_auto
                                ? 'تُخصم تلقائياً من مصروفات «سلف وعهد» المرتبطة بالموظف. المرحّل من الشهر السابق: '.number_format((float) $record->advance_carry_in, 2).' ج.م، والمرحّل للشهر التالي: '.number_format((float) $record->advance_carry_out, 2).' ج.م.'
                                : 'سلف يدوية غير مرتبطة بمصروفات «سلف وعهد».')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateNet($get, $set)),
                        Forms\Components\TextInput::make('cafeteria_deduction')
                            ->label('مسحوبات الكافتيريا')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->suffix('ج.م')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateNet($get, $set)),
                        Forms\Components\TextInput::make('absence_deduction')
                            ->label('خصم الغياب')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->suffix('ج.م')
                            ->helperText('يُحسب تلقائياً: الراتب الأساسي ÷ أيام الشهر × أيام الغياب')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateNet($get, $set)),
                        Forms\Components\TextInput::make('other_deductions')
                            ->label('خصومات أخرى')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->suffix('ج.م')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateNet($get, $set)),
                    ]),
                Forms\Components\Section::make('الترحيل والصافي')
                    ->description('يُحسب صافي الراتب تلقائياً ويمكن تعديله. عند تعديل كشف معتمد تُحدَّث القيود المالية تلقائياً.')
                    ->icon('heroicon-o-calculator')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('carried_from_previous')
                            ->label('مرحّل من الشهر السابق')
                            ->numeric()
                            ->default(0)
                            ->suffix('ج.م'),
                        Forms\Components\TextInput::make('carried_to_next')
                            ->label('مرحّل للشهر التالي')
                            ->numeric()
                            ->default(0)
                            ->suffix('ج.م'),
                        Forms\Components\TextInput::make('net_salary')
                            ->label('صافي الراتب')
                            ->numeric()
                            ->required()
                            ->default(0)
                            ->suffix('ج.م')
                            ->helperText('يُحسب تلقائياً من الإضافات والخصومات ويمكن تعديله'),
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
            ->recordTitle(fn (PayrollItem $record): string => $record->staff?->name ?? (string) $record->id)
            ->columns([
                Tables\Columns\TextColumn::make('staff.name')
                    ->label('الموظف')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('base_salary')
                    ->label('الراتب الأساسي')
                    ->money('EGP')
                    ->alignEnd()
                    ->sortable(),
                Tables\Columns\TextColumn::make('additions')
                    ->label('الإضافات')
                    ->money('EGP')
                    ->alignEnd()
                    ->state(fn (PayrollItem $record): float => (float) $record->bonus + (float) $record->other_additions),
                Tables\Columns\TextColumn::make('deductions')
                    ->label('الخصومات')
                    ->money('EGP')
                    ->alignEnd()
                    ->state(fn (PayrollItem $record): float => (float) $record->advances + (float) $record->cafeteria_deduction + (float) $record->absence_deduction + (float) $record->other_deductions),
                Tables\Columns\TextColumn::make('advances')
                    ->label('السلف المخصومة')
                    ->money('EGP')
                    ->alignEnd()
                    ->state(fn (PayrollItem $record): float => (float) $record->advances),
                Tables\Columns\TextColumn::make('advance_carry_in')
                    ->label('سلف مرحّلة من السابق')
                    ->money('EGP')
                    ->alignEnd()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('advance_carry_out')
                    ->label('سلف مرحّلة للشهر التالي')
                    ->money('EGP')
                    ->alignEnd()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('absence_days')
                    ->label('أيام الغياب')
                    ->numeric()
                    ->alignCenter()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('net_salary')
                    ->label('صافي الراتب')
                    ->money('EGP')
                    ->alignEnd()
                    ->weight('semibold')
                    ->sortable()
                    ->summarize(Sum::make()->money('EGP')->label('الإجمالي')),
                Tables\Columns\TextColumn::make('notes')
                    ->label('ملاحظات')
                    ->limit(40)
                    ->wrap()
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->emptyStateHeading('لا توجد بنود مرتبات')
            ->emptyStateDescription('أضف أول بند مرتبات لهذا الكشف.')
            ->emptyStateIcon('heroicon-o-calculator')
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->after(fn () => $this->syncAfterChange()),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->after(fn () => $this->syncAfterChange()),
                Tables\Actions\DeleteAction::make()
                    ->after(fn () => $this->syncAfterChange()),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->after(fn () => $this->syncAfterChange()),
                ]),
            ]);
    }

    private function syncAfterChange(): void
    {
        $payroll = $this->getOwnerRecord();
        $service = app(PayrollService::class);

        if ($payroll->status === PayrollStatus::Approved) {
            $service->syncApprovedPostings($payroll);

            return;
        }

        $service->syncAutomaticAdvancesForDraft($payroll);
    }

    private static function recalculateAbsence(Get $get, Set $set): void
    {
        $service = app(PayrollService::class);

        $deduction = $service->absenceDeduction(
            (float) $get('base_salary'),
            (int) $get('month_days'),
            (int) $get('absence_days'),
        );

        $set('absence_deduction', $deduction);
        $set('net_salary', $service->netSalary([
            'base_salary' => $get('base_salary'),
            'bonus' => $get('bonus'),
            'other_additions' => $get('other_additions'),
            'advances' => $get('advances'),
            'cafeteria_deduction' => $get('cafeteria_deduction'),
            'absence_deduction' => $deduction,
            'other_deductions' => $get('other_deductions'),
        ]));
    }

    private static function recalculateNet(Get $get, Set $set): void
    {
        $set('net_salary', app(PayrollService::class)->netSalary([
            'base_salary' => $get('base_salary'),
            'bonus' => $get('bonus'),
            'other_additions' => $get('other_additions'),
            'advances' => $get('advances'),
            'cafeteria_deduction' => $get('cafeteria_deduction'),
            'absence_deduction' => $get('absence_deduction'),
            'other_deductions' => $get('other_deductions'),
        ]));
    }
}
