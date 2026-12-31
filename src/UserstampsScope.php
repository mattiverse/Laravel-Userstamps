<?php

namespace Mattiverse\Userstamps;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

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

            $qualifiedUpdatedByColumn = $this->qualifyColumn($builder, $model->getUpdatedByColumn());

            if (array_key_exists($model->getUpdatedByColumn(), $values) || array_key_exists($qualifiedUpdatedByColumn, $values)) {
                return $builder->update($values);
            }

            $values[$this->qualifyColumnWhenJoined($builder, $model->getUpdatedByColumn())] = Userstamps::getUserId();

            return $builder->update($values);
        });

        $builder->macro('deleteWithUserstamps', function (Builder $builder) {
            $model = $builder->getModel();

            if (! $model->isUserstamping() || ! $model->usingSoftDeletes() || is_null($model->getDeletedByColumn()) || is_null(Userstamps::getUserId())) {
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

        return $this->qualifyColumn($builder, $column);
    }

    protected function qualifyColumn(Builder $builder, string $column): string
    {
        return last(preg_split('/\s+as\s+/i', $builder->getQuery()->from)).'.'.$column;
    }
}
