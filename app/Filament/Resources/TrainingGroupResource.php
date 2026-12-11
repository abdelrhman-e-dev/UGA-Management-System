<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\ConfiguresAdminTable;
use App\Filament\Resources\TrainingGroupResource\Pages;
use App\Models\TrainingGroup;
use App\Support\DeletionGuard;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TrainingGroupResource extends Resource
{
    use ConfiguresAdminTable;

    protected static ?string $model = TrainingGroup::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'الأكاديمية';

    protected static ?string $navigationLabel = 'المجموعات';

    protected static ?string $modelLabel = 'مجموعة';

    protected static ?string $pluralModelLabel = 'المجموعات';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('بيانات المجموعة')
                    ->description('الفريق والمدرب وقيمة الاشتراك الافتراضية.')
                    ->icon('heroicon-o-user-group')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('team_id')
                            ->label('الفريق')
                            ->relationship('team', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->prefixIcon('heroicon-o-users'),
                        Forms\Components\Select::make('coach_id')
                            ->label('المدرب المسؤول')
                            ->relationship('coach', 'name')
                            ->searchable()
                            ->preload()
                            ->prefixIcon('heroicon-o-user'),
                        Forms\Components\TextInput::make('name')
                            ->label('اسم المجموعة')
                            ->required()
                            ->maxLength(255)
                            ->prefixIcon('heroicon-o-user-group'),
                        Forms\Components\TextInput::make('default_fee')
                            ->label('قيمة الاشتراك الافتراضية')
                            ->numeric()
                            ->required()
                            ->default(0)
                            ->suffix('ج.م'),
                    ]),
                Forms\Components\Section::make('المواعيد')
                    ->description('أيام التدريب ووقت البداية والنهاية.')
                    ->icon('heroicon-o-calendar-days')
                    ->columns(2)
                    ->schema([
                        Forms\Components\CheckboxList::make('days')
                            ->label('أيام التدريب')
                            ->options(self::dayOptions())
                            ->columns(4)
                            ->columnSpanFull(),
                        Forms\Components\TimePicker::make('start_time')
                            ->label('وقت البداية')
                            ->seconds(false)
                            ->prefixIcon('heroicon-o-clock'),
                        Forms\Components\TimePicker::make('end_time')
                            ->label('وقت النهاية')
                            ->seconds(false)
                            ->prefixIcon('heroicon-o-clock'),
                    ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount('players')
            ->withSum('subscriptions', 'required_amount')
            ->withSum('subscriptions', 'paid_amount')
            ->withSum('subscriptions', 'arrears_amount');
    }

    public static function table(Table $table): Table
    {
        $dayOptions = self::dayOptions();

        return static::configureAdminTable($table)
            ->columns([
                Tables\Columns\TextColumn::make('team.name')
                    ->label('الفريق')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('name')
                    ->label('المجموعة')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('coach.name')
                    ->label('المدرب')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('default_fee')
                    ->label('الاشتراك')
                    ->money('EGP')
                    ->alignEnd()
                    ->sortable(),
                Tables\Columns\TextColumn::make('days')
                    ->label('الأيام')
                    ->formatStateUsing(fn ($state) => $dayOptions[$state] ?? $state)
                    ->bulleted()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('start_time')
                    ->label('من')
                    ->time()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('end_time')
                    ->label('إلى')
                    ->time()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('players_count')
                    ->label('اللاعبون')
                    ->numeric()
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('subscriptions_sum_required_amount')
                    ->label('الإيراد المتوقع')
                    ->money('EGP')
                    ->alignEnd()
                    ->placeholder('0'),
                Tables\Columns\TextColumn::make('subscriptions_sum_paid_amount')
                    ->label('المحصل')
                    ->money('EGP')
                    ->alignEnd()
                    ->placeholder('0'),
                Tables\Columns\TextColumn::make('subscriptions_sum_arrears_amount')
                    ->label('المؤخرات')
                    ->money('EGP')
                    ->alignEnd()
                    ->placeholder('0'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('team_id')
                    ->label('الفريق')
                    ->relationship('team', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->filtersFormColumns(2)
            ->emptyStateHeading('لا توجد مجموعات')
            ->emptyStateDescription('أضف أول مجموعة تدريبية لتوزيع اللاعبين والمواعيد.')
            ->emptyStateIcon('heroicon-o-calendar-days')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                DeletionGuard::configureDeleteAction(Tables\Actions\DeleteAction::make())
                    ->modalHeading('حذف المجموعة')
                    ->modalDescription('هل أنت متأكد من حذف هذه المجموعة؟ لا يمكن التراجع عن هذا الإجراء.')
                    ->modalSubmitActionLabel('نعم، احذف')
                    ->successNotificationTitle('تم حذف المجموعة'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    DeletionGuard::configureBulkDeleteAction(Tables\Actions\DeleteBulkAction::make())
                        ->modalHeading('حذف المجموعات المحددة')
                        ->modalDescription('هل أنت متأكد من حذف المجموعات المحددة؟ لا يمكن التراجع عن هذا الإجراء.')
                        ->modalSubmitActionLabel('نعم، احذف')
                        ->successNotificationTitle('تم حذف المجموعات المحددة'),
                ]),
            ])
            ->defaultSort('name');
    }

    private static function dayOptions(): array
    {
        return [
            'sat' => 'السبت',
            'sun' => 'الأحد',
            'mon' => 'الاثنين',
            'tue' => 'الثلاثاء',
            'wed' => 'الأربعاء',
            'thu' => 'الخميس',
            'fri' => 'الجمعة',
        ];
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTrainingGroups::route('/'),
            'create' => Pages\CreateTrainingGroup::route('/create'),
            'edit' => Pages\EditTrainingGroup::route('/{record}/edit'),
        ];
    }
}
