<?php

namespace App\Observers;

use App\Enum\CollectionRequest\CollectionRequestStatus;
use App\Services\Mail\MailerService;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\Log;

class ChangedCollectionRequestStatusObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(
        protected readonly MailerService $mailerService
    ){}

    public function updated(\App\Models\Collection\CollectionRequest $collectionRequest): void
    {
        Log::info('Novo status detecado', ['new_status' => $collectionRequest->status]);

        if ($collectionRequest->wasChanged('status') && $collectionRequest->status === CollectionRequestStatus::ACCEPTED) $this->mailerService->seendStatusChange($collectionRequest);
    }
}
