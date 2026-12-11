<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\TeamResource;
use App\Models\Team;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class TeamGroupsSummary extends BaseWidget
{
    protected static ?int $sort = 6;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('ملخص مجموعات الفرق')
            ->description('عدد المجموعات وأسماؤها لكل فريق')
            ->query(
                Team::query()
                    ->with('trainingGroups')
                    ->withCount('trainingGroups'),
            )
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('الفريق')
                    ->weight('medium')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('training_groups_count')
                    ->label('عدد المجموعات')
                    ->numeric()
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('trainingGroups.name')
                    ->label('المجموعات')
                    ->badge()
                    ->limitList(4)
                    ->expandableLimitedList()
                    ->placeholder('—'),
            ])
            ->recordUrl(fn (Team $record): string => TeamResource::getUrl('edit', ['record' => $record]))
            ->defaultSort('training_groups_count', 'desc')
            ->striped()
            ->paginated(false)
            ->emptyStateHeading('لا توجد فرق')
            ->emptyStateDescription('أضف فريقاً ومجموعاته لعرض الملخص.')
            ->emptyStateIcon('heroicon-o-users');
    }
}
