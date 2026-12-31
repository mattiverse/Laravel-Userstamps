<?php

namespace Mattiverse\Userstamps\Listeners;

use Illuminate\Database\Eloquent\Model;
use Mattiverse\Userstamps\Userstamps;

class Replicating
{
    public function handle(Model $model): void
    {
        if (! $model->isUserstamping() || is_null(Userstamps::getUserId())) {
            return;
        }

        if (! is_null($model->getCreatedByColumn())) {
            $model->{$model->getCreatedByColumn()} = null;
            $model->unsetRelation('creator');
        }

        if (! is_null($model->getUpdatedByColumn())) {
            $model->{$model->getUpdatedByColumn()} = null;
            $model->unsetRelation('editor');
        }
    }
}
