<?php

namespace App\Filament\Resources\PayrollResource\RelationManagers;

use App\Enums\PayrollStatus;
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
    protected static string $relationship = 'items';

    protected static ?string $title = 'بنود المرتبات';

    protected static bool $isLazy = false;

    public function form(Form $form): Form
    {
        return $form
            ->columns(2)
            ->schema([
                Forms\Components\Select::make('staff_id')
                    ->label('الموظف')
                    ->relationship('staff', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\TextInput::make('base_salary')
                    ->label('الراتب الأساسي')
                    ->numeric()
                    ->required()
                    ->minValue(0)
                    ->default(0)
                    ->suffix('ج.م')
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateAbsence($get, $set)),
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
                Forms\Components\TextInput::make('advances')
                    ->label('السلف')
                    ->numeric()
                    ->default(0)
                    ->minValue(0)
                    ->suffix('ج.م')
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
                    ->helperText('يُحسب تلقائياً من الإضافات والخصومات، ويمكن تعديله قبل الاعتماد'),
                Forms\Components\Textarea::make('notes')
                    ->label('ملاحظات')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitle(fn (PayrollItem $record): string => $record->staff?->name ?? (string) $record->id)
            ->columns([
                Tables\Columns\TextColumn::make('staff.name')
                    ->label('الموظف')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('base_salary')
                    ->label('الراتب الأساسي')
                    ->money('EGP')
                    ->sortable(),
                Tables\Columns\TextColumn::make('additions')
                    ->label('الإضافات')
                    ->money('EGP')
                    ->state(fn (PayrollItem $record): float => (float) $record->bonus + (float) $record->other_additions),
                Tables\Columns\TextColumn::make('deductions')
                    ->label('الخصومات')
                    ->money('EGP')
                    ->state(fn (PayrollItem $record): float => (float) $record->advances + (float) $record->cafeteria_deduction + (float) $record->absence_deduction + (float) $record->other_deductions),
                Tables\Columns\TextColumn::make('absence_days')
                    ->label('أيام الغياب')
                    ->numeric()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('net_salary')
                    ->label('صافي الراتب')
                    ->money('EGP')
                    ->sortable()
                    ->summarize(Sum::make()->money('EGP')->label('الإجمالي')),
                Tables\Columns\TextColumn::make('notes')
                    ->label('ملاحظات')
                    ->limit(40)
                    ->toggleable(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->visible(fn (): bool => $this->getOwnerRecord()->status === PayrollStatus::Draft),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(fn (): bool => $this->getOwnerRecord()->status === PayrollStatus::Draft),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (): bool => $this->getOwnerRecord()->status === PayrollStatus::Draft),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn (): bool => $this->getOwnerRecord()->status === PayrollStatus::Draft),
                ]),
            ]);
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
