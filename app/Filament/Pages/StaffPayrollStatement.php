<?php

namespace App\Filament\Pages;

use App\Models\Staff;
use App\Services\PayrollService;
use App\Support\Months;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Pages\Page;

class StaffPayrollStatement extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'المرتبات';

    protected static ?string $navigationLabel = 'كشف مرتبات موظف';

    protected static ?string $title = 'كشف مرتبات موظف';

    protected static ?string $slug = 'staff-payroll-statement';

    protected static ?int $navigationSort = 5;

    protected static string $view = 'filament.pages.staff-payroll-statement';

    public ?array $data = [];

    public function mount(): void
    {
        $staffId = request()->integer('staff_id');

        $this->form->fill([
            'staff_id' => $staffId > 0 && Staff::query()->whereKey($staffId)->exists()
                ? $staffId
                : Staff::query()->orderBy('name')->value('id'),
            'from_year' => now()->year,
            'from_month' => 1,
            'to_year' => now()->year,
            'to_month' => now()->month,
        ]);
    }

    public function form(Form $form): Form
    {
        $yearOptions = collect(range(now()->year - 5, now()->year + 1))
            ->mapWithKeys(fn (int $year): array => [$year => (string) $year])
            ->all();

        return $form
            ->statePath('data')
            ->schema([
                Forms\Components\Section::make('اختر الموظف والفترة')
                    ->description('يعرض الكشف رواتب الموظف المعتمدة والمسودات خلال الفترة المحددة.')
                    ->icon('heroicon-o-calendar-days')
                    ->columns(5)
                    ->schema([
                        Forms\Components\Select::make('staff_id')
                            ->label('الموظف')
                            ->options(fn (): array => Staff::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->prefixIcon('heroicon-o-user'),
                        Forms\Components\Select::make('from_year')
                            ->label('من سنة')
                            ->options($yearOptions)
                            ->required()
                            ->live(),
                        Forms\Components\Select::make('from_month')
                            ->label('من شهر')
                            ->options(Months::options())
                            ->required()
                            ->live(),
                        Forms\Components\Select::make('to_year')
                            ->label('إلى سنة')
                            ->options($yearOptions)
                            ->required()
                            ->live(),
                        Forms\Components\Select::make('to_month')
                            ->label('إلى شهر')
                            ->options(Months::options())
                            ->required()
                            ->live(),
                    ]),
            ]);
    }

    public function getStatement(): ?array
    {
        $staff = Staff::query()->find((int) ($this->data['staff_id'] ?? 0));

        if (! $staff) {
            return null;
        }

        return app(PayrollService::class)->staffStatement(
            $staff,
            (int) ($this->data['from_year'] ?? now()->year),
            (int) ($this->data['from_month'] ?? 1),
            (int) ($this->data['to_year'] ?? now()->year),
            (int) ($this->data['to_month'] ?? now()->month),
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_excel')
                ->label('تصدير Excel')
                ->icon('heroicon-o-table-cells')
                ->color('success')
                ->openUrlInNewTab()
                ->disabled(fn (): bool => blank($this->data['staff_id'] ?? null))
                ->url(fn (): string => $this->exportUrl('admin.staff.statement.export.excel')),
            Action::make('export_pdf')
                ->label('تصدير PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('danger')
                ->openUrlInNewTab()
                ->disabled(fn (): bool => blank($this->data['staff_id'] ?? null))
                ->url(fn (): string => $this->exportUrl('admin.staff.statement.export.pdf')),
        ];
    }

    private function exportUrl(string $routeName): string
    {
        $staffId = (int) ($this->data['staff_id'] ?? 0);

        if ($staffId <= 0) {
            return '#';
        }

        return route($routeName, [
            'staff' => $staffId,
            'from_year' => (int) ($this->data['from_year'] ?? now()->year),
            'from_month' => (int) ($this->data['from_month'] ?? 1),
            'to_year' => (int) ($this->data['to_year'] ?? now()->year),
            'to_month' => (int) ($this->data['to_month'] ?? now()->month),
        ]);
    }
}
