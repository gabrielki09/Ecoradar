<?php

namespace App\Http\Controllers\Mail;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mail\MailerConfigStoreRequest;
use App\Http\Requests\Mail\MailerConfigUpdateRequest;
use App\Services\Mail\MailerService;

class UserMailConfigController extends Controller
{
    public function __construct(
        protected MailerService $mailService
    ){}

    public function create(MailerConfigStoreRequest $req)
    {
        return apiSuccess(
            'Configuração cadastrada com sucesso!',
            [
                'email_config' => $this->mailService->updateOrCreate($req->validated())
            ],
            201
        );
    }

    public function update(MailerConfigUpdateRequest $req)
    {
        return apiSuccess(
            'Configuração alterada com sucesso!',
            [
                'email_config' => $this->mailService->updateOrCreate($req->validated())
            ],
            200
        );
    }
}
