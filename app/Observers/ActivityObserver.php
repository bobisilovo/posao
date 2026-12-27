<?php

namespace App\Observers;

use App\Enums\WorkSessionStatus;
use App\Models\User;
use App\Models\WorkSession;
use App\Support\ActivityLogger;
use Illuminate\Database\Eloquent\Model;

class ActivityObserver
{
    public function __construct(private ActivityLogger $logger) {}

    public function created(Model $model): void
    {
        if ($model instanceof WorkSession) {
            $model->loadMissing('user');
        }

        $this->logger->record(
            'created',
            $model,
            $this->logger->changesForCreated($model),
        );
    }

    public function updated(Model $model): void
    {
        if ($model instanceof WorkSession && $model->wasChanged('approval_status')) {
            $status = $model->approval_status;

            if ($status === WorkSessionStatus::Approved) {
                $actor = User::query()->find($model->approved_by_id);
                $model->loadMissing('user');

                $this->logger->record(
                    'approved',
                    $model,
                    $this->logger->changesForUpdated($model),
                    $actor,
                );

                return;
            }

            if ($status === WorkSessionStatus::Rejected) {
                $actor = User::query()->find($model->rejected_by_id);
                $model->loadMissing('user');

                $this->logger->record(
                    'rejected',
                    $model,
                    $this->logger->changesForUpdated($model),
                    $actor,
                );

                return;
            }
        }

        $this->logger->record(
            'updated',
            $model,
            $this->logger->changesForUpdated($model),
        );
    }

    public function deleted(Model $model): void
    {
        $this->logger->record(
            'deleted',
            $model,
            $this->logger->changesForDeleted($model),
        );
    }
}
