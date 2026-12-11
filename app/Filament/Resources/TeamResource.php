<?php

namespace App\Filament\Resources;

use App\Enums\CoachRole;
use App\Filament\Concerns\ConfiguresAdminTable;
use App\Filament\Resources\TeamResource\Pages;
use App\Models\Staff;
use App\Models\Team;
use App\Support\DeletionGuard;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TeamResource extends Resource
{
    use ConfiguresAdminTable;

    protected static ?string $model = Team::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'الأكاديمية';

    protected static ?string $navigationLabel = 'الفرق';

    protected static ?string $modelLabel = 'فريق';

    protected static ?string $pluralModelLabel = 'الفرق';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('بيانات الفريق')
                    ->description('اسم الفريق وحالته والمدربون والمساعدون المسؤولون عنه.')
                    ->icon('heroicon-o-users')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('اسم الفريق')
                            ->required()
                            ->maxLength(255)
                            ->prefixIcon('heroicon-o-users'),
                        Forms\Components\Toggle::make('is_active')
                            ->label('نشط')
                            ->default(true)
                            ->inline(false),
                        Forms\Components\Select::make('trainer_ids')
                            ->label('المدربون')
                            ->multiple()
                            ->options(fn (): array => Staff::query()
                                ->withCoachRole(CoachRole::Trainer)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull()
                            ->helperText('يجب اختيار مدرب واحد على الأقل للفريق.'),
                        Forms\Components\Select::make('assistant_ids')
                            ->label('المساعدون')
                            ->multiple()
                            ->options(fn (): array => Staff::query()
                                ->withCoachRole(CoachRole::Assistant)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->preload()
                            ->columnSpanFull()
                            ->helperText('اختياري. يمكن للمساعد العمل مع أكثر من فريق.'),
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
        return parent::getEloquentQuery()
            ->with(['trainers', 'assistants'])
            ->withCount(['trainingGroups', 'staff', 'trainers', 'assistants']);
    }

    public static function table(Table $table): Table
    {
        return static::configureAdminTable($table)
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('اسم الفريق')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('description')
                    ->label('الوصف')
                    ->limit(50)
                    ->wrap()
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('trainers.name')
                    ->label('المدربون')
                    ->badge()
                    ->separator('، ')
                    ->placeholder('غير معيّن')
                    ->color(fn (): string => 'success'),
                Tables\Columns\TextColumn::make('assistants.name')
                    ->label('المساعدون')
                    ->badge()
                    ->separator('، ')
                    ->placeholder('—')
                    ->color(fn (): string => 'warning')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('training_groups_count')
                    ->label('عدد المجموعات')
                    ->numeric()
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('trainers_count')
                    ->label('عدد المدربين')
                    ->numeric()
                    ->badge()
                    ->color('success')
                    ->sortable(),
                Tables\Columns\TextColumn::make('assistants_count')
                    ->label('عدد المساعدين')
                    ->numeric()
                    ->badge()
                    ->color('warning')
                    ->sortable(),
                Tables\Columns\TextColumn::make('staff_count')
                    ->label('الموظفون بالفريق الأساسي')
                    ->numeric()
                    ->badge()
                    ->color('gray')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('نشط')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ الإنشاء')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('نشط'),
                Tables\Filters\SelectFilter::make('trainers')
                    ->label('المدرب')
                    ->relationship('trainers', 'name')
                    ->searchable(),
                Tables\Filters\SelectFilter::make('assistants')
                    ->label('المساعد')
                    ->relationship('assistants', 'name')
                    ->searchable(),
            ])
            ->filtersFormColumns(2)
            ->emptyStateHeading('لا توجد فرق')
            ->emptyStateDescription('أضف أول فريق لبدء تنظيم المجموعات والمدربين.')
            ->emptyStateIcon('heroicon-o-users')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                DeletionGuard::configureDeleteAction(Tables\Actions\DeleteAction::make())
                    ->modalHeading('حذف الفريق')
                    ->modalDescription('هل أنت متأكد من حذف هذا الفريق؟ لا يمكن التراجع عن هذا الإجراء.')
                    ->modalSubmitActionLabel('نعم، احذف')
                    ->successNotificationTitle('تم حذف الفريق'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    DeletionGuard::configureBulkDeleteAction(Tables\Actions\DeleteBulkAction::make())
                        ->modalHeading('حذف الفرق المحددة')
                        ->modalDescription('هل أنت متأكد من حذف الفرق المحددة؟ لا يمكن التراجع عن هذا الإجراء.')
                        ->modalSubmitActionLabel('نعم، احذف')
                        ->successNotificationTitle('تم حذف الفرق المحددة'),
                ]),
            ])
            ->defaultSort('name');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTeams::route('/'),
            'create' => Pages\CreateTeam::route('/create'),
            'edit' => Pages\EditTeam::route('/{record}/edit'),
        ];
    }
}
