<?php

namespace App\Models\Mail;

use App\Enum\MailHistoryStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'email_to',
    'email_from',
    'table_origem',
    'table_origem_id',
    'last_error',
    'contet',
    'status'
])]
class MailHistory extends Model
{
    protected $casts = [
        'stauts' => MailHistoryStatus::class
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
