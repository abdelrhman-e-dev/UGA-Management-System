<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\ConfiguresAdminTable;
use App\Filament\Resources\SubscriptionResource\Pages;
use App\Filament\Resources\SubscriptionResource\RelationManagers;
use App\Models\Player;
use App\Models\Subscription;
use App\Models\TrainingGroup;
use App\Support\DeletionGuard;
use App\Support\Months;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SubscriptionResource extends Resource
{
    use ConfiguresAdminTable;

    protected static ?string $model = Subscription::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'الأكاديمية';

    protected static ?string $navigationLabel = 'الاشتراكات';

    protected static ?string $modelLabel = 'اشتراك';

    protected static ?string $pluralModelLabel = 'الاشتراكات';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('بيانات الاشتراك')
                    ->description('اختر اللاعب والمجموعة والشهر الخاص بالاشتراك.')
                    ->icon('heroicon-o-banknotes')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('player_id')
                            ->label('اللاعب')
                            ->relationship('player', 'full_name')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->required()
                            ->prefixIcon('heroicon-o-user')
                            ->afterStateUpdated(function (Set $set, ?string $state) {
                                $player = $state ? Player::with('trainingGroup')->find($state) : null;

                                $set('training_group_id', $player?->training_group_id);
                                $set('required_amount', $player?->trainingGroup?->default_fee ?? 0);
                            }),
                        Forms\Components\Select::make('training_group_id')
                            ->label('المجموعة')
                            ->relationship('trainingGroup', 'name')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->required()
                            ->prefixIcon('heroicon-o-user-group')
                            ->afterStateUpdated(fn (Set $set, ?string $state) => $set(
                                'required_amount',
                                $state ? (TrainingGroup::find($state)?->default_fee ?? 0) : 0,
                            )),
                        Forms\Components\TextInput::make('year')
                            ->label('السنة')
                            ->numeric()
                            ->required()
                            ->default(now()->year)
                            ->minValue(2000)
                            ->maxValue(2100)
                            ->prefixIcon('heroicon-o-calendar'),
                        Forms\Components\Select::make('month')
                            ->label('الشهر')
                            ->options(Months::options())
                            ->default(now()->month)
                            ->required()
                            ->prefixIcon('heroicon-o-calendar-days'),
                    ]),
                Forms\Components\Section::make('المبالغ')
                    ->description('تُحسب المتأخرات تلقائياً من قيمة الاشتراك والمدفوعات والخصم.')
                    ->icon('heroicon-o-calculator')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('required_amount')
                            ->label('قيمة الاشتراك')
                            ->numeric()
                            ->required()
                            ->default(0)
                            ->minValue(0)
                            ->suffix('ج.م'),
                        Forms\Components\TextInput::make('discount_amount')
                            ->label('الخصم')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->suffix('ج.م'),
                    ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['player', 'trainingGroup']);
    }

    public static function table(Table $table): Table
    {
        return static::configureAdminTable($table)
            ->columns([
                Tables\Columns\TextColumn::make('player.full_name')
                    ->label('اللاعب')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('player.code')
                    ->label('الكود')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('trainingGroup.name')
                    ->label('المجموعة')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('year')
                    ->label('السنة')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('month')
                    ->label('الشهر')
                    ->formatStateUsing(fn ($state) => Months::options()[(int) $state] ?? $state)
                    ->sortable(),
                Tables\Columns\TextColumn::make('required_amount')
                    ->label('قيمة الاشتراك')
                    ->money('EGP')
                    ->alignEnd()
                    ->sortable()
                    ->summarize(Sum::make()->money('EGP')->label('الإجمالي')),
                Tables\Columns\TextColumn::make('paid_amount')
                    ->label('المدفوع')
                    ->money('EGP')
                    ->alignEnd()
                    ->sortable()
                    ->summarize(Sum::make()->money('EGP')->label('الإجمالي')),
                Tables\Columns\TextColumn::make('discount_amount')
                    ->label('الخصم')
                    ->money('EGP')
                    ->alignEnd()
                    ->toggleable()
                    ->summarize(Sum::make()->money('EGP')->label('الإجمالي')),
                Tables\Columns\TextColumn::make('arrears_amount')
                    ->label('المتأخرات')
                    ->money('EGP')
                    ->badge()
                    ->color(fn ($state) => (float) $state > 0 ? 'danger' : ((float) $state < 0 ? 'warning' : 'success'))
                    ->alignEnd()
                    ->sortable()
                    ->summarize(Sum::make()->money('EGP')->label('الإجمالي')),
                Tables\Columns\TextColumn::make('payment_date')
                    ->label('تاريخ آخر سداد')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('year')
                    ->label('السنة')
                    ->options(fn () => Subscription::query()->distinct()->orderByDesc('year')->pluck('year', 'year')->all()),
                Tables\Filters\SelectFilter::make('month')
                    ->label('الشهر')
                    ->options(Months::options()),
                Tables\Filters\SelectFilter::make('training_group_id')
                    ->label('المجموعة')
                    ->relationship('trainingGroup', 'name')
                    ->searchable(),
                Tables\Filters\Filter::make('has_arrears')
                    ->label('عليه متأخرات')
                    ->query(fn (Builder $query) => $query->where('arrears_amount', '>', 0))
                    ->toggle(),
            ])
            ->filtersFormColumns(2)
            ->emptyStateHeading('لا توجد اشتراكات')
            ->emptyStateDescription('أضف اشتراكاً جديداً لمتابعة المدفوعات والمتأخرات.')
            ->emptyStateIcon('heroicon-o-banknotes')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                DeletionGuard::configureDeleteAction(Tables\Actions\DeleteAction::make())
                    ->modalHeading('حذف الاشتراك')
                    ->modalDescription('هل أنت متأكد من حذف هذا الاشتراك؟ سيتم حذف المدفوعات المرتبطة به أيضاً ولا يمكن التراجع.')
                    ->modalSubmitActionLabel('نعم، احذف')
                    ->successNotificationTitle('تم حذف الاشتراك'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    DeletionGuard::configureBulkDeleteAction(Tables\Actions\DeleteBulkAction::make())
                        ->modalHeading('حذف الاشتراكات المحددة')
                        ->modalDescription('هل أنت متأكد من حذف الاشتراكات المحددة؟ سيتم حذف المدفوعات المرتبطة بها أيضاً ولا يمكن التراجع.')
                        ->modalSubmitActionLabel('نعم، احذف')
                        ->successNotificationTitle('تم حذف الاشتراكات المحددة'),
                ]),
            ])
            ->defaultSort('year', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\PaymentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSubscriptions::route('/'),
            'create' => Pages\CreateSubscription::route('/create'),
            'edit' => Pages\EditSubscription::route('/{record}/edit'),
        ];
    }
}
