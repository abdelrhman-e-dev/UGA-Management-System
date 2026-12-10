<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\ConfiguresAdminTable;
use App\Filament\Resources\StaffResource\Pages;
use App\Models\JobGrade;
use App\Models\Staff;
use Filament\Forms;
use Filament\Forms\Form;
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
                    ->description('البيانات الوظيفية وارتباط الموظف بالفريق.')
                    ->icon('heroicon-o-user-group')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('اسم الموظف')
                            ->required()
                            ->maxLength(255)
                            ->prefixIcon('heroicon-o-user'),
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
                            }),
                        Forms\Components\Select::make('team_id')
                            ->label('الفريق')
                            ->relationship('team', 'name')
                            ->searchable()
                            ->preload()
                            ->prefixIcon('heroicon-o-users'),
                        Forms\Components\Toggle::make('is_active')
                            ->label('نشط')
                            ->default(true)
                            ->inline(false),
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
        return parent::getEloquentQuery()->with(['jobGrade', 'team']);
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
                Tables\Columns\TextColumn::make('jobGrade.title')
                    ->label('الدرجة الوظيفية')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('team.name')
                    ->label('الفريق')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),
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
                Tables\Filters\SelectFilter::make('team_id')
                    ->label('الفريق')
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
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStaff::route('/'),
            'create' => Pages\CreateStaff::route('/create'),
            'edit' => Pages\EditStaff::route('/{record}/edit'),
        ];
    }
}
