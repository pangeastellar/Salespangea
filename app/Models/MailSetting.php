<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'is_enabled', 'host', 'port', 'encryption', 'username', 'password',
    'from_address', 'from_name',
])]
#[Hidden(['password'])]
class MailSetting extends Model
{
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'port' => 'integer',
            'password' => 'encrypted',
        ];
    }

    public static function current(): ?self
    {
        return self::query()->first();
    }
}
