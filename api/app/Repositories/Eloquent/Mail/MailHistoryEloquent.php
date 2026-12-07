<?php

namespace App\Repositories\Eloquent\Mail;

use App\Models\Mail\MailHistory;
use App\Repositories\Eloquent\BaseEloquent;
use App\Repositories\Interface\Mail\MailHistoryInterface;

class MailHistoryEloquent extends BaseEloquent implements MailHistoryInterface
{
    protected function modelClass(): string
    {
        return MailHistory::class;
    }
}