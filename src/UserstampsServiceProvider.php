<?php

namespace Mattiverse\Userstamps;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\ServiceProvider;

class UserstampsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->registerBlueprintMacros();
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

        Blueprint::macro(
            'userstampsUuid',
            function (string $createdByColumn = 'created_by', string $updatedByColumn = 'updated_by') {
                $this->uuidUserstamps($createdByColumn, $updatedByColumn);
            }
        );

        Blueprint::macro(
            'userstampsUuidSoftDeletes',
            function (string $deletedByColumn = 'deleted_by') {
                $this->uuidUserstampSoftDeletes($deletedByColumn);
            }
        );

        Blueprint::macro(
            'dropUserstampsUuid',
            function (string $createdByColumn = 'created_by', string $updatedByColumn = 'updated_by') {
                $this->dropUserstamps($createdByColumn, $updatedByColumn);
            }
        );

        Blueprint::macro(
            'dropUserstampsUuidSoftDeletes',
            function (string $deletedByColumn = 'deleted_by') {
                $this->dropUserstampSoftDeletes($deletedByColumn);
            }
        );
    }
}
