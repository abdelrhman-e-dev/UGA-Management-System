<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['access_password', 'visible_widgets'])]
#[Hidden(['access_password'])]
class DirectorSetting extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'visible_widgets' => 'array',
        ];
    }
}
