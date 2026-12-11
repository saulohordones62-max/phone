<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserDashboardPreference extends Model
{
    protected $fillable = [
        'user_id',
        'favorites',
        'module_order',
        'compact',
        'layout',
    ];

    protected function casts(): array
    {
        return [
            'favorites' => 'array',
            'module_order' => 'array',
            'compact' => 'boolean',
        ];
    }
}
