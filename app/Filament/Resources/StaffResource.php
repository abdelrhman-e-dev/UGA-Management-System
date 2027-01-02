<?php

namespace App\Filament\Resources;

use App\Enums\CoachRole;
use App\Filament\Concerns\ConfiguresAdminTable;
use App\Filament\Pages\StaffPayrollStatement;
use App\Filament\Resources\StaffResource\Pages;
use App\Models\JobGrade;
use App\Models\Staff;
use App\Models\Team;
use App\Models\TrainingGroup;
use App\Support\DeletionGuard;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StaffResource extends Resource
{
    use ConfiguresAdminTable;

    protected static ?string $model = Staff::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'المرتبات';

    protected static ?string $navigationLabel = 'الموظفون';

    protected static ?string $modelLabel = 'موظف';

    protected static ?string $pluralModelLabel = 'الموظفون';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('بيانات الموظف')
                    ->description('البيانات الوظيفية وبيانات الاتصال. تحدد الدرجة الوظيفية ما إذا كان الموظف مدربًا أو مساعدًا.')
                    ->icon('heroicon-o-user-group')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('اسم الموظف')
                            ->required()
                            ->maxLength(255)
                            ->prefixIcon('heroicon-o-user'),
                        Forms\Components\TextInput::make('phone')
                            ->label('رقم الهاتف')
                            ->tel()
                            ->required()
                            ->maxLength(30)
                            ->prefixIcon('heroicon-o-phone'),
                        Forms\Components\TextInput::make('phone_2')
                            ->label('رقم الهاتف الثاني')
                            ->tel()
                            ->maxLength(30)
                            ->prefixIcon('heroicon-o-device-phone-mobile')
                            ->helperText('اختياري'),
                        Forms\Components\Select::make('job_grade_id')
                            ->label('الدرجة الوظيفية')
                            ->relationship('jobGrade', 'title')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->prefixIcon('heroicon-o-briefcase')
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                $set(
                                    'base_salary',
                                    $state ? (JobGrade::find($state)?->default_base_salary ?? 0) : 0,
                                );

                                if (self::roleForGrade($state) === null) {
                                    $set('team_ids', []);
                                    $set('group_ids', []);
                                }
                            }),
                        Forms\Components\Select::make('team_id')
                            ->label('الفريق')
                            ->relationship('team', 'name')
                            ->searchable()
                            ->preload()
                            ->prefixIcon('heroicon-o-users')
                            ->visible(fn (Get $get): bool => self::roleForGrade($get('job_grade_id')) === null)
                            ->helperText('الفريق الأساسي للموظف غير المدرب.'),
                        Forms\Components\Toggle::make('is_active')
                            ->label('نشط')
                            ->default(true)
                            ->inline(false),
                        Forms\Components\Toggle::make('exclude_from_payroll')
                            ->label('استبعاد من كشوف المرتبات')
                            ->helperText('عند التفعيل لن يُضاف الموظف تلقائياً إلى كشوف المرتبات الجديدة.')
                            ->default(false)
                            ->inline(false),
                        Forms\Components\Select::make('team_ids')
                            ->label('فرق التدريب')
                            ->multiple()
                            ->options(Team::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->preload()
                            ->live()
                            ->visible(fn (Get $get): bool => self::roleForGrade($get('job_grade_id')) !== null)
                            ->afterStateUpdated(fn (Set $set) => $set('group_ids', []))
                            ->helperText('اختر فريقًا واحدًا على الأقل. يمكن للمدرب أو المساعد العمل مع أكثر من فريق.')
                            ->columnSpanFull(),
                        Forms\Components\Select::make('group_ids')
                            ->label('المجموعات التي يدربها')
                            ->multiple()
                            ->options(fn (Get $get): array => self::groupOptions($get('team_ids')))
                            ->searchable()
                            ->preload()
                            ->visible(fn (Get $get): bool => self::roleForGrade($get('job_grade_id')) !== null)
                            ->helperText('تظهر مجموعات الفرق المختارة فقط.')
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('الصورة والعنوان')
                    ->description('بيانات اختيارية تظهر في الملف الشخصي للمدرب.')
                    ->icon('heroicon-o-identification')
                    ->columns(2)
                    ->schema([
                        Forms\Components\FileUpload::make('photo')
                            ->label('الصورة الشخصية')
                            ->image()
                            ->disk('uploads')
                            ->directory('staff-photos')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(2048)
                            ->helperText('اختياري — تُحفظ مباشرة في مجلد public/uploads.'),
                        Forms\Components\Textarea::make('address')
                            ->label('العنوان')
                            ->rows(3)
                            ->maxLength(500)
                            ->helperText('اختياري'),
                    ]),
                Forms\Components\Section::make('الراتب')
                    ->description('يمكن تعديل الراتب الأساسي بعد اختيار الدرجة الوظيفية.')
                    ->icon('heroicon-o-banknotes')
                    ->schema([
                        Forms\Components\TextInput::make('base_salary')
                            ->label('الراتب الأساسي')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->default(0)
                            ->suffix('ج.م'),
                    ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['jobGrade', 'team'])
            ->withCount(['teams', 'coachedGroups']);
    }

    public static function table(Table $table): Table
    {
        return static::configureAdminTable($table)
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('اسم الموظف')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('phone')
                    ->label('رقم الهاتف')
                    ->searchable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('phone_2')
                    ->label('رقم الهاتف الثاني')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('jobGrade.coach_role')
                    ->label('الدور')
                    ->badge()
                    ->formatStateUsing(fn (?CoachRole $state): string => $state?->getLabel() ?? 'موظف')
                    ->color(fn (?CoachRole $state): string => match ($state) {
                        CoachRole::Trainer => 'success',
                        CoachRole::Assistant => 'warning',
                        null => 'gray',
                    }),
                Tables\Columns\TextColumn::make('jobGrade.title')
                    ->label('الدرجة الوظيفية')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('team.name')
                    ->label('الفريق الأساسي')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('teams_count')
                    ->label('فرق التدريب')
                    ->numeric()
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('coached_groups_count')
                    ->label('المجموعات')
                    ->numeric()
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('base_salary')
                    ->label('الراتب الأساسي')
                    ->money('EGP')
                    ->alignEnd()
                    ->sortable()
                    ->summarize(Sum::make()->money('EGP')->label('الإجمالي')),
                Tables\Columns\TextColumn::make('is_active')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state ? 'نشط' : 'غير نشط')
                    ->color(fn ($state): string => $state ? 'success' : 'danger'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('أُنشئ في')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('job_grade_id')
                    ->label('الدرجة الوظيفية')
                    ->relationship('jobGrade', 'title')
                    ->searchable(),
                Tables\Filters\SelectFilter::make('coach_role')
                    ->label('الدور')
                    ->options(['employee' => 'موظف'] + CoachRole::options())
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'employee' => $query->where(function (Builder $query): void {
                                $query->whereDoesntHave('jobGrade')
                                    ->orWhereHas('jobGrade', fn (Builder $query): Builder => $query->whereNull('coach_role'));
                            }),
                            null, '' => $query,
                            default => $query->whereHas(
                                'jobGrade',
                                fn (Builder $query): Builder => $query->where('coach_role', $data['value']),
                            ),
                        };
                    }),
                Tables\Filters\SelectFilter::make('team_id')
                    ->label('الفريق الأساسي')
                    ->relationship('team', 'name')
                    ->searchable(),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('الحالة')
                    ->trueLabel('نشط')
                    ->falseLabel('غير نشط'),
            ])
            ->filtersFormColumns(2)
            ->emptyStateHeading('لا يوجد موظفون')
            ->emptyStateDescription('أضف أول موظف لبدء إدارة الرواتب والدرجات الوظيفية.')
            ->emptyStateIcon('heroicon-o-user-group')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('view_profile')
                    ->label('الملف الشخصي')
                    ->icon('heroicon-o-identification')
                    ->url(fn (Staff $record): string => static::getUrl('view', ['record' => $record]))
                    ->visible(fn (Staff $record): bool => $record->coachRole() !== null),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('payroll_statement')
                    ->label('كشف المرتبات')
                    ->icon('heroicon-o-document-text')
                    ->url(fn (Staff $record): string => StaffPayrollStatement::getUrl(['staff_id' => $record->getKey()])),
                DeletionGuard::configureDeleteAction(Tables\Actions\DeleteAction::make())
                    ->modalHeading('حذف الموظف')
                    ->modalDescription('هل أنت متأكد من حذف هذا الموظف؟ لا يمكن التراجع عن هذا الإجراء.')
                    ->modalSubmitActionLabel('نعم، احذف')
                    ->successNotificationTitle('تم حذف الموظف'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    DeletionGuard::configureBulkDeleteAction(Tables\Actions\DeleteBulkAction::make())
                        ->modalHeading('حذف الموظفين المحددين')
                        ->modalDescription('هل أنت متأكد من حذف الموظفين المحددين؟ لا يمكن التراجع عن هذا الإجراء.')
                        ->modalSubmitActionLabel('نعم، احذف')
                        ->successNotificationTitle('تم حذف الموظفين المحددين'),
                ]),
            ])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStaff::route('/'),
            'create' => Pages\CreateStaff::route('/create'),
            'view' => Pages\ViewStaff::route('/{record}'),
            'edit' => Pages\EditStaff::route('/{record}/edit'),
        ];
    }

    private static function roleForGrade(mixed $gradeId): ?CoachRole
    {
        if (blank($gradeId)) {
            return null;
        }

        return JobGrade::query()->find($gradeId)?->coach_role;
    }

    /**
     * @return array<string, array<int, string>>
     */
    private static function groupOptions(mixed $teamIds): array
    {
        $ids = collect(is_array($teamIds) ? $teamIds : [])
            ->filter(fn ($id): bool => $id !== null && $id !== '')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($ids === []) {
            return [];
        }

        return TrainingGroup::query()
            ->whereIn('team_id', $ids)
            ->with('team')
            ->orderBy('name')
            ->get()
            ->groupBy(fn (TrainingGroup $group): string => $group->team?->name ?? 'بدون فريق')
            ->map(fn ($groups): array => $groups->pluck('name', 'id')->all())
            ->all();
    }
}
