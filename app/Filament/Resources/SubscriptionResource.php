<?php

namespace App\Filament\Resources;

use App\Enums\PaymentMethod;
use App\Filament\Concerns\ConfiguresAdminTable;
use App\Filament\Resources\SubscriptionResource\Pages;
use App\Filament\Resources\SubscriptionResource\RelationManagers;
use App\Models\Player;
use App\Models\Subscription;
use App\Models\Team;
use App\Support\DeletionGuard;
use App\Support\Months;
use Closure;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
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
                    ->description('اختر الفريق واللاعب والشهر الخاص بالاشتراك. تُجلب المجموعة وقيمة الاشتراك تلقائياً من اللاعب.')
                    ->icon('heroicon-o-banknotes')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('team_id')
                            ->label('الفريق')
                            ->options(Team::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->preload()
                            ->live()
                            ->required()
                            ->dehydrated(false)
                            ->afterStateUpdated(function (Set $set): void {
                                $set('player_id', null);
                                $set('training_group_id', null);
                                $set('required_amount', 0);
                            })
                            ->prefixIcon('heroicon-o-users')
                            ->helperText('يُستخدم لتصفية اللاعبين وعرض مجموعات الفريق.'),
                        Forms\Components\Select::make('player_id')
                            ->label('اللاعب')
                            ->options(fn (Get $get): array => self::playerOptions($get('team_id')))
                            ->searchable()
                            ->preload()
                            ->live()
                            ->required()
                            ->disabled(fn (Get $get): bool => blank($get('team_id')))
                            ->placeholder(fn (Get $get): string => blank($get('team_id')) ? 'اختر الفريق أولًا' : 'اختر اللاعب')
                            ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                if (blank($value)) {
                                    return;
                                }

                                if (blank($get('team_id'))) {
                                    $fail('اختر الفريق أولًا.');

                                    return;
                                }

                                $player = Player::with('trainingGroup')->find($value);

                                if (! $player?->trainingGroup) {
                                    $fail('اللاعب المختار غير مرتبط بمجموعة تدريبية.');

                                    return;
                                }

                                if ((int) $player->trainingGroup->team_id !== (int) $get('team_id')) {
                                    $fail('اللاعب المختار لا يتبع الفريق المحدد.');
                                }
                            })
                            ->prefixIcon('heroicon-o-user')
                            ->afterStateUpdated(function (Set $set, ?string $state) {
                                $player = $state ? Player::with('trainingGroup')->find($state) : null;

                                $set('training_group_id', $player?->training_group_id);
                                $set('required_amount', $player?->trainingGroup?->default_fee ?? 0);
                            }),
                        Forms\Components\Hidden::make('training_group_id'),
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
                Forms\Components\Section::make('المدفوعات')
                    ->description('أضف الدفعات المحصلة مع الاشتراك. سيتم تحديث المدفوع والمتأخرات تلقائياً بعد الحفظ.')
                    ->icon('heroicon-o-banknotes')
                    ->visibleOn('create')
                    ->schema([
                        Forms\Components\Repeater::make('payments')
                            ->relationship('payments')
                            ->label('الدفعات')
                            ->addActionLabel('إضافة دفعة')
                            ->defaultItems(0)
                            ->columns(2)
                            ->schema([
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
                                Forms\Components\DatePicker::make('paid_at')
                                    ->label('تاريخ السداد')
                                    ->required()
                                    ->default(now())
                                    ->prefixIcon('heroicon-o-calendar')
                                    ->helperText('تُحتسب الدفعة على شهر الاشتراك الحالي وليس على تاريخ السداد.'),
                                Forms\Components\Textarea::make('notes')
                                    ->label('ملاحظات')
                                    ->rows(3)
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }

    private static function playerOptions(mixed $teamId): array
    {
        if (blank($teamId)) {
            return [];
        }

        return Player::query()
            ->whereNotNull('training_group_id')
            ->whereHas('trainingGroup', fn (Builder $query): Builder => $query->where('team_id', $teamId))
            ->orderBy('full_name')
            ->pluck('full_name', 'id')
            ->all();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['player', 'trainingGroup.team'])
            ->select('subscriptions.*')
            ->selectRaw('EXISTS (
                SELECT 1
                FROM subscriptions AS previous_subscriptions
                WHERE previous_subscriptions.player_id = subscriptions.player_id
                  AND (
                      previous_subscriptions.year < subscriptions.year
                      OR (
                          previous_subscriptions.year = subscriptions.year
                          AND previous_subscriptions.month < subscriptions.month
                      )
                  )
            ) AS has_previous_subscriptions');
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
                Tables\Columns\TextColumn::make('trainingGroup.team.name')
                    ->label('الفريق')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('has_previous_subscriptions')
                    ->label('اشتراكات سابقة')
                    ->state(fn (Subscription $record): ?string => $record->getAttribute('has_previous_subscriptions') ? 'سابقة' : null)
                    ->badge()
                    ->color('warning')
                    ->placeholder('—')
                    ->toggleable(),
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
                    ->options(fn (): array => Subscription::query()
                        ->distinct()
                        ->orderByDesc('year')
                        ->pluck('year')
                        ->push(now()->year)
                        ->unique()
                        ->sortDesc()
                        ->mapWithKeys(fn (int|string $year): array => [(int) $year => (string) $year])
                        ->all())
                    ->default(now()->year),
                Tables\Filters\SelectFilter::make('month')
                    ->label('الشهر')
                    ->options(Months::options())
                    ->default(now()->month),
                Tables\Filters\SelectFilter::make('team_id')
                    ->label('الفريق')
                    ->options(fn () => Team::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $query, $teamId): Builder => $query->whereHas(
                            'trainingGroup',
                            fn (Builder $query): Builder => $query->where('team_id', $teamId),
                        ),
                    )),
                Tables\Filters\Filter::make('payment_date')
                    ->label('تاريخ آخر سداد')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('من'),
                        Forms\Components\DatePicker::make('until')->label('إلى'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $query, $date) => $query->whereDate('payment_date', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $query, $date) => $query->whereDate('payment_date', '<=', $date));
                    }),
                Tables\Filters\Filter::make('has_arrears')
                    ->label('عليه متأخرات')
                    ->query(fn (Builder $query) => $query
                        ->forActivePlayers()
                        ->where('arrears_amount', '>', 0))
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
