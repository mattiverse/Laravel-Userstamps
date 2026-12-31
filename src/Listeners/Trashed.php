<?php

namespace Mattiverse\Userstamps\Listeners;

use Illuminate\Database\Eloquent\Model;
use Mattiverse\Userstamps\Userstamps;

class Trashed
{
    public function handle(Model $model): void
    {
        if (! $model->isUserstamping() || is_null($model->getDeletedByColumn())) {
            return;
        }

        if (is_null($model->getAttributes()[$model->getDeletedByColumn()] ?? null)) {
            $model->{$model->getDeletedByColumn()} = Userstamps::getUserId();
        }

        if (! $model->isDirty()) {
            return;
        }

        $model->newQueryForUserstamping()
            ->toBase()
            ->update($model->getDirty());

        $model->syncChanges();
        $model->syncOriginal();
    }
}
