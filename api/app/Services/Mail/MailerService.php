<?php

namespace App\Services\Mail;

use App\Mail\EcoRadar\ChangeStatus;
use App\Models\Collection\CollectionRequest;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Enum\MailHistoryStatus;
use App\Exceptions\MailExceptions\NotConfiguredRequestMailException;
use App\Models\Collector\CollectorProfile;
use App\Models\Company\Company;
use App\Repositories\Interface\Mail\MailHistoryInterface;
use App\Repositories\Interface\Mail\UserMailSettingInterface;

class MailerService
{
    public function __construct(
        protected UserMailSettingInterface $userMailSettingRepository,
        protected MailHistoryInterface $mailHistoryRepository
    ){}

    public function updateOrCreate(array $data)
    {
        $mailAlreadyExists = $this->userMailSettingRepository->findBy(
            parameters: [
                'email' => $data['email']
            ],
            columns: [
                'id'
            ]
        );

        if ($mailAlreadyExists) return;

        $this->userMailSettingRepository->updateOrCreate(
            uniqueColumns: [
                'user_id',
                'email'
            ],

            data: $data
        );
    }

    public function seendStatusChange(CollectionRequest $collectionRequest)
    {
        Log::channel('email')->info('called seendStatusChange');

        try {
            /** @var User $user */
            $requester = $collectionRequest->requester;

            if (! $requester->email) throw new \RuntimeException('Solicitante sem e-mail cadastrado.');

            /** @var Company|CollectorProfile $provider */
            $provider = $collectionRequest->acceptedCompany 
                ?? $collectionRequest->acceptedCollectorProfile;

            /** @var User $userProvider */    

            if (! $provider) throw new \RuntimeException('Prestador aceito não localizado.');

            $userMailConfig = $provider->user?->mailConfig;

            $mailHistory = $this->mailHistoryRepository->create([
                'user_id' => $requester->getKey(),
                'email_to' => $requester->email,
                'email_from' => $userMailConfig?->email,
                'table_origem' => $collectionRequest->getTable(),
                'table_origem_id' => $collectionRequest->getKey(),
                'contet' => "Alteração de status da solicitação #{$collectionRequest->getKey()}.",
                'status' => MailHistoryStatus::PENDING->value,
            ]);

            if (! $userMailConfig?->email) {
                throw new NotConfiguredRequestMailException();
            }

            Log::channel('email')->info('Dados de envio de e-mail', [
                'requester' => $requester,
                'collectionRequest' => $collectionRequest
            ]);

            Mail::to($requester->email)->send(
                new ChangeStatus($collectionRequest)
            );

            $this->mailHistoryRepository->update(
                $mailHistory,
                [
                    'status' => MailHistoryStatus::SENT,
                    'updated_at' => now()
                ]
            );
        } catch (\Throwable $th) {
            Log::channel('email')->error('Erro no envio de e-mail', [
                'collection_request_id' => $collectionRequest->getKey(),
                'exception' => $th,
                'message' => $th->getMessage(),
                'file' => $th->getFile(),
                'line' => $th->getLine(),
                'trace' => $th->getTrace()
            ]);

            if ($mailHistory === null) return;

            $status = $th instanceof NotConfiguredRequestMailException
                ? MailHistoryStatus::NO_CONFIGURED
                : MailHistoryStatus::ERROR;
            try {

                $this->mailHistoryRepository->update(
                    $mailHistory,
                    [
                        'status' => $status,
                        'last_error' => $th->getMessage(),
                        'updated_at' => now()
                    ]
                );
            } catch (\Throwable $historyException) {
                Log::channel('email')->error('Falha ao atualizar o histórico de e-mail', [
                    'exception' => $historyException,
                ]);
            }
        }
    }
}
