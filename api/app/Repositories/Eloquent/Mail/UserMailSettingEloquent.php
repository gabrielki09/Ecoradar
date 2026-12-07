<?php

namespace App\Repositories\Eloquent\Mail;

use App\Models\Mail\UserMailSetting;
use App\Repositories\Eloquent\BaseEloquent;
use App\Repositories\Interface\Mail\UserMailSettingInterface;

class UserMailSettingEloquent extends BaseEloquent implements UserMailSettingInterface
{
    protected function modelClass(): string
    {
        return UserMailSetting::class;
    }
}