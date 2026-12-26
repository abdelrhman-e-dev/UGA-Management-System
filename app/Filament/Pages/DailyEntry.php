<?php

namespace App\Filament\Pages;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Enums\RevenueType;
use App\Models\Expense;
use App\Models\Player;
use App\Models\Revenue;
use App\Models\Staff;
use App\Services\DailyLedgerService;
use App\Support\Months;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class DailyEntry extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'الحسابات';

    protected static ?string $navigationLabel = 'السجل اليومي';

    protected static ?string $title = 'السجل اليومي';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.daily-entry';

    public ?array $data = [];

    private ?Collection $days = null;

    private ?array $breakdown = null;

    public function mount(): void
    {
        $this->form->fill([
            'year' => now()->year,
            'month' => now()->month,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->statePath('data')
            ->schema([
                Forms\Components\Section::make('اختر الفترة')
                    ->description('اختر السنة والشهر لعرض حركة السجل اليومي. تُحتسب اشتراكات الشهر حسب شهر الاشتراك، وتظهر الدفعات المقدمة قبل بداية الشهر والمتأخرات المحصلة بعد نهايته.')
                    ->icon('heroicon-o-calendar-days')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('year')
                            ->label('السنة')
                            ->options(fn () => collect(range(now()->year - 5, now()->year + 1))
                                ->mapWithKeys(fn (int $year) => [$year => (string) $year])
                                ->all())
                            ->prefixIcon('heroicon-o-calendar')
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshDays()),
                        Forms\Components\Select::make('month')
                            ->label('الشهر')
                            ->options(Months::options())
                            ->prefixIcon('heroicon-o-calendar-days')
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshDays()),
                    ]),
            ]);
    }

    public function getDays(): Collection
    {
        if ($this->days !== null) {
            return $this->days;
        }

        $year = (int) ($this->data['year'] ?? now()->year);
        $month = (int) ($this->data['month'] ?? now()->month);

        return $this->days = app(DailyLedgerService::class)->forMonth($year, $month);
    }

    public function getBreakdown(): array
    {
        if ($this->breakdown !== null) {
            return $this->breakdown;
        }

        $year = (int) ($this->data['year'] ?? now()->year);
        $month = (int) ($this->data['month'] ?? now()->month);

        return $this->breakdown = app(DailyLedgerService::class)->breakdown($year, $month);
    }

    public function refreshDays(): void
    {
        $this->days = null;
        $this->breakdown = null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('addIncome')
                ->label('إضافة إيراد')
                ->icon('heroicon-o-plus-circle')
                ->color('success')
                ->form([
                    Forms\Components\Select::make('type')
                        ->label('النوع')
                        ->options(RevenueType::class)
                        ->default(RevenueType::Other)
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('player_id', null)),
                    Forms\Components\Select::make('player_id')
                        ->label('اللاعب (اختياري)')
                        ->options(fn () => Player::query()->orderBy('full_name')->pluck('full_name', 'id')->all())
                        ->searchable()
                        ->preload()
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
                        ->default(today()),
                    Forms\Components\Textarea::make('notes')
                        ->label('ملاحظات')
                        ->columnSpanFull(),
                ])
                ->action(function (array $data): void {
                    Revenue::create($data);

                    $this->refreshDays();

                    Notification::make()
                        ->success()
                        ->title('تم تسجيل الإيراد')
                        ->send();
                }),
            Action::make('addExpense')
                ->label('إضافة مصروف')
                ->icon('heroicon-o-minus-circle')
                ->color('danger')
                ->form([
                    Forms\Components\Select::make('category')
                        ->label('النوع')
                        ->options(ExpenseCategory::manualOptions())
                        ->default(ExpenseCategory::AcademyOps)
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('staff_id', null)),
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
                    Forms\Components\DatePicker::make('expense_date')
                        ->label('تاريخ الدفع')
                        ->required()
                        ->default(today()),
                    Forms\Components\Select::make('target_year')
                        ->label('سنة الاحتساب')
                        ->options(fn () => collect(range(now()->year - 5, now()->year + 1))
                            ->mapWithKeys(fn (int $year) => [$year => (string) $year])
                            ->all())
                        ->default(fn () => (int) ($this->data['year'] ?? now()->year))
                        ->required(),
                    Forms\Components\Select::make('target_month')
                        ->label('شهر الاحتساب')
                        ->options(Months::options())
                        ->default(fn () => (int) ($this->data['month'] ?? now()->month))
                        ->required(),
                    Forms\Components\Select::make('staff_id')
                        ->label(fn (Get $get) => self::categoryOf($get('category')) === ExpenseCategory::Private
                            ? 'المدرب (اختياري)'
                            : 'الموظف')
                        ->options(fn () => Staff::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->preload()
                        ->required(fn (Get $get) => self::categoryOf($get('category')) === ExpenseCategory::Advances)
                        ->helperText(fn (Get $get) => self::categoryOf($get('category')) === ExpenseCategory::Advances
                            ? 'تُخصم السلف تلقائياً من مرتب الموظف في شهر الاحتساب، ويُرحّل المتبقي للشهر التالي.'
                            : null)
                        ->visible(fn (Get $get) => in_array(self::categoryOf($get('category')), [ExpenseCategory::Advances, ExpenseCategory::Private], true)),
                    Forms\Components\Textarea::make('description')
                        ->label('الوصف')
                        ->columnSpanFull(),
                ])
                ->action(function (array $data): void {
                    Expense::create($data);

                    $this->refreshDays();

                    Notification::make()
                        ->success()
                        ->title('تم تسجيل المصروف')
                        ->send();
                }),
        ];
    }

    private static function typeOf(mixed $state): ?RevenueType
    {
        return $state instanceof RevenueType ? $state : RevenueType::tryFrom((string) $state);
    }

    private static function categoryOf(mixed $state): ?ExpenseCategory
    {
        return $state instanceof ExpenseCategory ? $state : ExpenseCategory::tryFrom((string) $state);
    }
}
