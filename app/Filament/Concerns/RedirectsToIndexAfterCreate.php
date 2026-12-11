<?php

namespace App\Filament\Concerns;

trait RedirectsToIndexAfterCreate
{
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
