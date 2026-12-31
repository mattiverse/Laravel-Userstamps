<?php

namespace Mattiverse\Userstamps;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Queue\Queue;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class UserstampsServiceProvider extends ServiceProvider
{
    protected bool $isResolvingUser = false;

    public function boot(): void
    {
        $this->registerBlueprintMacros();
        $this->shareUserWithQueuedJobs();
    }

    protected function registerBlueprintMacros(): void
    {
        Blueprint::macro(
            'userstamps',
            function (string $createdByColumn = 'created_by', string $updatedByColumn = 'updated_by') {
                $this->foreignId($createdByColumn)->nullable();
                $this->foreignId($updatedByColumn)->nullable();
            }
        );

        Blueprint::macro(
            'userstampSoftDeletes',
            function (string $deletedByColumn = 'deleted_by') {
                $this->foreignId($deletedByColumn)->nullable();
            }
        );

        Blueprint::macro(
            'dropUserstamps',
            function (string $createdByColumn = 'created_by', string $updatedByColumn = 'updated_by') {
                $this->dropColumn($createdByColumn, $updatedByColumn);
            }
        );

        Blueprint::macro(
            'dropUserstampSoftDeletes',
            function (string $deletedByColumn = 'deleted_by') {
                $this->dropColumn($deletedByColumn);
            }
        );

        Blueprint::macro(
            'uuidUserstamps',
            function (string $createdByColumn = 'created_by', string $updatedByColumn = 'updated_by') {
                $this->foreignUuid($createdByColumn)->nullable();
                $this->foreignUuid($updatedByColumn)->nullable();
            }
        );

        Blueprint::macro(
            'uuidUserstampSoftDeletes',
            function (string $deletedByColumn = 'deleted_by') {
                $this->foreignUuid($deletedByColumn)->nullable();
            }
        );

        Blueprint::macro(
            'ulidUserstamps',
            function (string $createdByColumn = 'created_by', string $updatedByColumn = 'updated_by') {
                $this->foreignUlid($createdByColumn)->nullable();
                $this->foreignUlid($updatedByColumn)->nullable();
            }
        );

        Blueprint::macro(
            'ulidUserstampSoftDeletes',
            function (string $deletedByColumn = 'deleted_by') {
                $this->foreignUlid($deletedByColumn)->nullable();
            }
        );

        /**
         * @deprecated Use uuidUserstamps() instead.
         */
        Blueprint::macro(
            'userstampsUuid',
            function (string $createdByColumn = 'created_by', string $updatedByColumn = 'updated_by') {
                $this->uuidUserstamps($createdByColumn, $updatedByColumn);
            }
        );

        /**
         * @deprecated Use uuidUserstampSoftDeletes() instead.
         */
        Blueprint::macro(
            'userstampsUuidSoftDeletes',
            function (string $deletedByColumn = 'deleted_by') {
                $this->uuidUserstampSoftDeletes($deletedByColumn);
            }
        );

        /**
         * @deprecated Use dropUserstamps() instead.
         */
        Blueprint::macro(
            'dropUserstampsUuid',
            function (string $createdByColumn = 'created_by', string $updatedByColumn = 'updated_by') {
                $this->dropUserstamps($createdByColumn, $updatedByColumn);
            }
        );

        /**
         * @deprecated Use dropUserstampSoftDeletes() instead.
         */
        Blueprint::macro(
            'dropUserstampsUuidSoftDeletes',
            function (string $deletedByColumn = 'deleted_by') {
                $this->dropUserstampSoftDeletes($deletedByColumn);
            }
        );
    }

    protected function shareUserWithQueuedJobs(): void
    {
        Queue::createPayloadUsing(fn () => [
            Userstamps::USER_ID_CONTEXT_KEY => rescue(fn () => $this->encodedUserIdForJob(), report: false),
        ]);

        Event::listen(function (JobProcessing $event) {
            if ($event->job instanceof SyncJob) {
                return;
            }

            Context::addHidden(
                Userstamps::USER_ID_CONTEXT_KEY,
                $event->job->payload()[Userstamps::USER_ID_CONTEXT_KEY] ?? null
            );
        });
    }

    protected function encodedUserIdForJob(): ?string
    {
        if ($this->isResolvingUser) {
            return Context::getHidden(Userstamps::USER_ID_CONTEXT_KEY);
        }

        $this->isResolvingUser = true;

        try {
            $userId = Userstamps::getUserId();
        } finally {
            $this->isResolvingUser = false;
        }

        return is_null($userId) ? null : base64_encode(serialize($userId));
    }
}
