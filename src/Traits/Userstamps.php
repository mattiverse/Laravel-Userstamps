<?php

namespace Mattiverse\Userstamps\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;
use Mattiverse\Userstamps\UserstampsScope;

trait Userstamps
{
    protected bool $userstamping = true;

    public static function bootUserstamps(): void
    {
        static::addGlobalScope(new UserstampsScope);

        static::registerListeners();
    }

    public static function registerListeners(): void
    {
        static::creating('Mattiverse\Userstamps\Listeners\Creating@handle');
        static::updating('Mattiverse\Userstamps\Listeners\Updating@handle');
        static::replicating('Mattiverse\Userstamps\Listeners\Replicating@handle');

        if (static::usingSoftDeletes()) {
            static::softDeleted('Mattiverse\Userstamps\Listeners\Trashed@handle');
            static::restoring('Mattiverse\Userstamps\Listeners\Restoring@handle');
        }
    }

    public static function usingSoftDeletes(): bool
    {
        return in_array('Illuminate\Database\Eloquent\SoftDeletes', class_uses_recursive(get_called_class()));
    }

    /**
     * @throws LogicException
     */
    public function creator(): BelongsTo
    {
        if (is_null($this->getCreatedByColumn())) {
            throw new LogicException('The [CREATED_BY] column is disabled on model ['.static::class.'].');
        }

        return $this->belongsTo($this->getUserClass(), $this->getCreatedByColumn());
    }

    /**
     * @throws LogicException
     */
    public function editor(): BelongsTo
    {
        if (is_null($this->getUpdatedByColumn())) {
            throw new LogicException('The [UPDATED_BY] column is disabled on model ['.static::class.'].');
        }

        return $this->belongsTo($this->getUserClass(), $this->getUpdatedByColumn());
    }

    /**
     * @throws LogicException
     */
    public function destroyer(): BelongsTo
    {
        if (is_null($this->getDeletedByColumn())) {
            throw new LogicException('The [DELETED_BY] column is disabled on model ['.static::class.'].');
        }

        return $this->belongsTo($this->getUserClass(), $this->getDeletedByColumn());
    }

    public function getCreatedByColumn(): ?string
    {
        return defined('static::CREATED_BY') ? constant(static::class.'::CREATED_BY') : 'created_by';
    }

    public function getUpdatedByColumn(): ?string
    {
        return defined('static::UPDATED_BY') ? constant(static::class.'::UPDATED_BY') : 'updated_by';
    }

    public function getDeletedByColumn(): ?string
    {
        return defined('static::DELETED_BY') ? constant(static::class.'::DELETED_BY') : 'deleted_by';
    }

    public function isUserstamping(): bool
    {
        return $this->userstamping && \Mattiverse\Userstamps\Userstamps::isUserstamping();
    }

    public function stopUserstamping(): void
    {
        $this->userstamping = false;
    }

    public function startUserstamping(): void
    {
        $this->userstamping = true;
    }

    public function newQueryForUserstamping(): Builder
    {
        return $this->setKeysForSaveQuery($this->newModelQuery());
    }

    protected function getUserClass(): string
    {
        return \Mattiverse\Userstamps\Userstamps::getUserModel();
    }
}
