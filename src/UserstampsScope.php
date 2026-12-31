<?php

namespace Mattiverse\Userstamps;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserstampsScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        //
    }

    public function extend(Builder $builder): void
    {
        $builder->macro('updateWithUserstamps', function (Builder $builder, $values) {
            $model = $builder->getModel();

            if (! $model->isUserstamping() || is_null($model->getUpdatedByColumn()) || is_null(Userstamps::getUserId())) {
                return $builder->update($values);
            }

            unset($values[$model->getUpdatedByColumn()]);

            $values[$this->qualifyColumnWhenJoined($builder, $model->getUpdatedByColumn())] = Userstamps::getUserId();

            return $builder->update($values);
        });

        $builder->macro('deleteWithUserstamps', function (Builder $builder) {
            $model = $builder->getModel();

            if (! $model->isUserstamping() || ! in_array(SoftDeletes::class, class_uses_recursive($model)) || is_null($model->getDeletedByColumn()) || is_null(Userstamps::getUserId())) {
                return $builder->delete();
            }

            $builder->update([
                $this->qualifyColumnWhenJoined($builder, $model->getDeletedByColumn()) => Userstamps::getUserId(),
            ]);

            return $builder->delete();
        });

        $builder->macro('restoreWithUserstamps', function (Builder $builder) {
            $model = $builder->getModel();

            if (! $model->isUserstamping() || is_null($model->getDeletedByColumn())) {
                return $builder->restore();
            }

            $builder->withTrashed();

            return $builder->update([
                $this->qualifyColumnWhenJoined($builder, $model->getDeletedAtColumn()) => null,
                $this->qualifyColumnWhenJoined($builder, $model->getDeletedByColumn()) => null,
            ]);
        });
    }

    protected function qualifyColumnWhenJoined(Builder $builder, string $column): string
    {
        if ((array) $builder->getQuery()->joins === []) {
            return $column;
        }

        return last(preg_split('/\s+as\s+/i', $builder->getQuery()->from)).'.'.$column;
    }
}
