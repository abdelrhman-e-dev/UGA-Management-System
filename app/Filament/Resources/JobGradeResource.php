<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\ConfiguresAdminTable;
use App\Filament\Resources\JobGradeResource\Pages;
use App\Models\JobGrade;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class JobGradeResource extends Resource
{
    use ConfiguresAdminTable;

    protected static ?string $model = JobGrade::class;

    protected static ?string $navigationIcon = 'heroicon-o-briefcase';

    protected static ?string $navigationGroup = 'المرتبات';

    protected static ?string $navigationLabel = 'الدرجات الوظيفية';

    protected static ?string $modelLabel = 'درجة وظيفية';

    protected static ?string $pluralModelLabel = 'الدرجات الوظيفية';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('بيانات الدرجة الوظيفية')
                    ->description('يُستخدم الراتب الافتراضي عند إضافة موظف جديد بهذه الدرجة.')
                    ->icon('heroicon-o-briefcase')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('المسمى الوظيفي')
                            ->required()
                            ->maxLength(255)
                            ->prefixIcon('heroicon-o-briefcase'),
                        Forms\Components\TextInput::make('default_base_salary')
                            ->label('الراتب الأساسي الافتراضي')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->suffix('ج.م'),
                    ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('staff');
    }

    public static function table(Table $table): Table
    {
        return static::configureAdminTable($table)
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('المسمى الوظيفي')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('default_base_salary')
                    ->label('الراتب الأساسي الافتراضي')
                    ->money('EGP')
                    ->alignEnd()
                    ->sortable()
                    ->summarize(Sum::make()->money('EGP')->label('الإجمالي')),
                Tables\Columns\TextColumn::make('staff_count')
                    ->label('عدد الموظفين')
                    ->numeric()
                    ->badge()
                    ->color('gray')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('أُنشئ في')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->emptyStateHeading('لا توجد درجات وظيفية')
            ->emptyStateDescription('أضف أول درجة وظيفية لتسهيل إضافة الموظفين.')
            ->emptyStateIcon('heroicon-o-briefcase')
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
            ->defaultSort('title');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListJobGrades::route('/'),
            'create' => Pages\CreateJobGrade::route('/create'),
            'edit' => Pages\EditJobGrade::route('/{record}/edit'),
        ];
    }
}
