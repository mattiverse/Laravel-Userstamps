<?php

namespace Mattiverse\Userstamps\Listeners;

use Illuminate\Database\Eloquent\Model;
use Mattiverse\Userstamps\Userstamps;

class Updating
{
    public function handle(Model $model): void
    {
        if (! $model->isUserstamping() || is_null($model->getUpdatedByColumn()) || is_null(Userstamps::getUserId())) {
            return;
        }

        if ($model->isDirty($model->getUpdatedByColumn())) {
            return;
        }

        $model->{$model->getUpdatedByColumn()} = Userstamps::getUserId();
    }
}
