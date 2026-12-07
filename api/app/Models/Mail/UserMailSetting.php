<?php

namespace App\Models\Mail;

use App\Models\User;
use Illuminate\Console\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'email',
    'app_password',
    'smpt',
    'port',
    'auto_tls',
    'enable_ssl',
])]

#[Hidden(['app_password'])]

class UserMailSetting extends Model
{
    protected function casts()
    {
        return [
            'auto_tls' => 'boolena',
            'enable_ssl' => 'boolena',
            'app_password' => 'encrypted'
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}