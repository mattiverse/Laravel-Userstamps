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
            function () {
                $this->foreignId('created_by')->nullable();
                $this->foreignId('updated_by')->nullable();
            }
        );

        Blueprint::macro(
            'userstampSoftDeletes',
            function () {
                $this->foreignId('deleted_by')->nullable();
            }
        );

        Blueprint::macro(
            'dropUserstamps',
            function () {
                $this->dropColumn('created_by', 'updated_by');
            }
        );

        Blueprint::macro(
            'dropUserstampSoftDeletes',
            function () {
                $this->dropColumn('deleted_by');
            }
        );

        Blueprint::macro(
            'uuidUserstamps',
            function () {
                $this->foreignUuid('created_by')->nullable();
                $this->foreignUuid('updated_by')->nullable();
            }
        );

        Blueprint::macro(
            'uuidUserstampSoftDeletes',
            function () {
                $this->foreignUuid('deleted_by')->nullable();
            }
        );

        Blueprint::macro(
            'userstampsUuid',
            function () {
                $this->uuidUserstamps();
            }
        );

        Blueprint::macro(
            'userstampsUuidSoftDeletes',
            function () {
                $this->uuidUserstampSoftDeletes();
            }
        );

        Blueprint::macro(
            'dropUserstampsUuid',
            function () {
                $this->dropUserstamps();
            }
        );

        Blueprint::macro(
            'dropUserstampsUuidSoftDeletes',
            function () {
                $this->dropUserstampSoftDeletes();
            }
        );
    }
}
