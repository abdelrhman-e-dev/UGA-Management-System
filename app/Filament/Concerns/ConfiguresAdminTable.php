<?php

namespace App\Filament\Concerns;

use Filament\Tables\Table;

trait ConfiguresAdminTable
{
    protected static function configureAdminTable(Table $table): Table
    {
        return $table
            ->striped()
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->extremePaginationLinks()
            ->persistSearchInSession()
            ->persistFiltersInSession()
            ->persistSortInSession();
    }
}
