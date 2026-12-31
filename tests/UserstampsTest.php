<?php

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mattiverse\Userstamps\Traits\Userstamps as UserstampsTrait;
use Mattiverse\Userstamps\Userstamps;
use Orchestra\Testbench\TestCase;

class UserstampsTest extends TestCase
{
    protected array $afterApplicationCreatedCallbacks = [
        'UserstampsTest::handleSetup',
    ];

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('app.debug', 'true');
        $app['config']->set('auth.providers.users.model', TestUser::class);

        $app['config']->set('database.default', 'testbench');
        $app['config']->set('database.connections.testbench', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        $app['config']->set('hashing', ['driver' => 'bcrypt']);
        $app['config']->set('queue.default', 'database');
    }

    protected function getPackageProviders($app)
    {
        return ['Mattiverse\Userstamps\UserstampsServiceProvider'];
    }

    protected static function handleSetUp(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('remember_token')->nullable();
        });

        Schema::create('foos', function (Blueprint $table) {
            $table->increments('id');
            $table->string('bar');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->unsignedBigInteger('alt_created_by')->nullable();
            $table->unsignedBigInteger('alt_updated_by')->nullable();
            $table->unsignedBigInteger('alt_deleted_by')->nullable();
        });

        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });

        TestUser::create([
            'id' => 1,
        ]);

        TestUser::create([
            'id' => 2,
        ]);
    }

    protected function tearDown(): void
    {
        Model::preventAccessingMissingAttributes(false);
        Userstamps::resolveUsing(null);
        Userstamps::useUserModel(null);

        parent::tearDown();
    }

    protected function createFoo(): Foo
    {
        return Foo::create([
            'bar' => 'foo',
        ]);
    }

    protected function createFooChildWithSoftDeletes(): FooChildWithSoftDeletes
    {
        return FooChildWithSoftDeletes::create([
            'bar' => 'foo',
        ]);
    }

    protected function createFooWithSoftDeletes(): FooWithSoftDeletes
    {
        return FooWithSoftDeletes::create([
            'bar' => 'foo',
        ]);
    }

    protected function createFooWithCustomColumnNames(): FooWithCustomColumnNames
    {
        return FooWithCustomColumnNames::create([
            'bar' => 'foo',
        ]);
    }

    protected function createFooWithCustomUserClass(): FooWithCustomUserClass
    {
        return FooWithCustomUserClass::create([
            'bar' => 'foo',
        ]);
    }

    protected function createFooWithDeletedByAccessor(): FooWithDeletedByAccessor
    {
        return FooWithDeletedByAccessor::create([
            'bar' => 'foo',
        ]);
    }

    protected function createFooWithMissingDeletedByColumn(): FooWithMissingDeletedByColumn
    {
        return FooWithMissingDeletedByColumn::create([
            'bar' => 'foo',
        ]);
    }

    protected function createFooWithNullCreatedByColumnName(): FooWithNullCreatedByColumnName
    {
        return FooWithNullCreatedByColumnName::create([
            'bar' => 'foo',
        ]);
    }

    protected function createFooWithNullUpdatedByColumnName(): FooWithNullUpdatedByColumnName
    {
        return FooWithNullUpdatedByColumnName::create([
            'bar' => 'foo',
        ]);
    }

    protected function createFooWithNullDeletedByColumnName(): FooWithNullDeletedByColumnName
    {
        return FooWithNullDeletedByColumnName::create([
            'bar' => 'foo',
        ]);
    }

    protected function createFooWithNullColumnNames(): FooWithNullColumnNames
    {
        return FooWithNullColumnNames::create([
            'bar' => 'foo',
        ]);
    }

    protected function pretendOnMySql(Closure $callback): array
    {
        DB::extend('mysql', fn () => new MySqlConnection(DB::connection('testbench')->getPdo()));

        return DB::connection('mysql')->pretend($callback);
    }

    public function test_created_by_and_updated_by_is_set_on_new_model_when_user_is_present(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFoo();

        $this->assertEquals(1, $foo->created_by);
        $this->assertEquals(1, $foo->updated_by);
    }

    public function test_created_by_is_null_on_new_model_when_user_is_not_present(): void
    {
        $foo = $this->createFoo();

        $this->assertNull($foo->created_by);
        $this->assertNull($foo->updated_by);
    }

    public function test_created_by_is_not_changed_when_model_is_updated(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFoo();

        $this->app['auth']->loginUsingId(2);

        $foo->update([
            'bar' => 'bar',
        ]);

        $this->assertEquals(1, $foo->created_by);
    }

    public function test_created_by_and_updated_by_are_kept_on_new_model_when_set_explicitly(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = Foo::create([
            'bar' => 'foo',
            'created_by' => 2,
            'updated_by' => 2,
        ]);

        $this->assertEquals(2, $foo->created_by);
        $this->assertEquals(2, $foo->updated_by);
    }

    public function test_updated_by_is_set_when_user_is_present(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFoo();

        $this->app['auth']->loginUsingId(2);

        $foo->update([
            'bar' => 'bar',
        ]);

        $this->assertEquals(2, $foo->updated_by);
    }

    public function test_updated_by_is_kept_when_set_explicitly(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFoo();

        $foo->update([
            'updated_by' => 2,
        ]);

        $this->assertEquals(2, $foo->fresh()->updated_by);
    }

    public function test_updated_by_is_not_changed_when_user_is_not_present(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFoo();

        $this->app['auth']->logout();

        $foo->update([
            'bar' => 'bar',
        ]);

        $this->assertEquals(1, $foo->updated_by);
    }

    public function test_deleted_by_is_set_on_soft_deleting_model_when_user_is_present(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithSoftDeletes();

        $this->assertNull($foo->deleted_by);

        $foo->delete();

        $this->assertEquals(1, $foo->deleted_by);
    }

    public function test_deleted_by_is_saved_when_soft_deleting_model(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithSoftDeletes();

        $foo->delete();

        $this->assertEquals(1, FooWithSoftDeletes::onlyTrashed()->first()->deleted_by);
    }

    public function test_deleted_by_is_saved_when_soft_deleting_partially_selected_model(): void
    {
        $this->app['auth']->loginUsingId(1);

        $this->createFooWithSoftDeletes();

        Model::preventAccessingMissingAttributes();

        FooWithSoftDeletes::select('id')->first()->delete();

        $this->assertEquals(1, FooWithSoftDeletes::onlyTrashed()->first()->deleted_by);
    }

    public function test_deleted_by_accessor_is_not_applied_to_the_saved_value_when_soft_deleting_model(): void
    {
        $this->app['auth']->loginUsingId(1);

        $this->createFooWithDeletedByAccessor()->delete();

        $this->assertEquals(1, DB::table('foos')->value('deleted_by'));
    }

    public function test_deleted_by_is_saved_on_the_soft_deleted_model_when_its_key_was_changed(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithSoftDeletes();

        $foo->id = 2;
        $foo->delete();

        $this->assertEquals(1, FooWithSoftDeletes::onlyTrashed()->first()->deleted_by);
    }

    public function test_deleted_by_is_not_set_on_soft_deleting_model_when_user_is_not_present(): void
    {
        $foo = $this->createFooWithSoftDeletes();

        $foo->delete();

        $this->assertNull($foo->deleted_by);
    }

    public function test_deleted_by_is_kept_on_soft_deleting_model_when_set_explicitly(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithSoftDeletes();

        $foo->deleted_by = 2;
        $foo->delete();

        $this->assertEquals(2, FooWithSoftDeletes::onlyTrashed()->first()->deleted_by);
    }

    public function test_deleted_by_is_not_set_when_soft_delete_is_cancelled(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithSoftDeletes();

        FooWithSoftDeletes::deleting(fn () => false);

        $foo->delete();

        $this->assertNull($foo->fresh()->deleted_by);
    }

    public function test_deleted_by_is_not_set_when_force_deleting_model(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithSoftDeletes();

        $foo->forceDelete();

        $this->assertNull($foo->deleted_by);
    }

    public function test_unsaved_changes_are_saved_when_soft_deleting_model(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithSoftDeletes();

        $foo->bar = 'bar';
        $foo->delete();

        $this->assertEquals('bar', FooWithSoftDeletes::onlyTrashed()->first()->bar);
        $this->assertFalse($foo->isDirty());
    }

    public function test_unsaved_changes_are_saved_when_soft_deleting_model_without_user(): void
    {
        $foo = $this->createFooWithSoftDeletes();

        $foo->bar = 'bar';
        $foo->delete();

        $this->assertEquals('bar', FooWithSoftDeletes::onlyTrashed()->first()->bar);
    }

    public function test_deleted_by_is_a_changed_attribute_after_soft_deleting_model(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithSoftDeletes();

        $foo->delete();

        $this->assertTrue($foo->wasChanged('deleted_by'));
    }

    public function test_created_by_is_still_set_after_saving_deleted_by_fails(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithMissingDeletedByColumn();

        $this->assertThrows(fn () => $foo->delete(), QueryException::class);

        $this->assertEquals(1, $this->createFoo()->created_by);
    }

    public function test_deleted_by_is_null_when_restoring_model(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithSoftDeletes();

        $foo->delete();
        $foo->restore();

        $this->assertNull($foo->deleted_by);
    }

    public function test_deleted_by_is_saved_as_null_when_restoring_model(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithSoftDeletes();

        $foo->delete();
        $foo->restore();

        $this->assertNull($foo->fresh()->deleted_by);
    }

    public function test_updated_by_is_not_changed_when_deleting_model(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithSoftDeletes();

        $this->app['auth']->loginUsingId(2);

        $foo->delete();

        $this->assertEquals(1, $foo->updated_by);
    }

    public function test_deleted_by_is_set_on_soft_deleting_child_model(): void
    {
        $this->app['auth']->loginUsingId(1);

        $this->createFoo();

        $foo = $this->createFooChildWithSoftDeletes();

        $foo->delete();

        $this->assertEquals(1, $foo->deleted_by);
    }

    public function test_custom_column_names_are_supported(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithCustomColumnNames();

        $this->assertEquals(1, $foo->alt_created_by);
        $this->assertEquals(1, $foo->alt_updated_by);
        $this->assertNull($foo->created_by);
        $this->assertNull($foo->updated_by);

        $this->app['auth']->loginUsingId(2);

        $foo->update([
            'bar' => 'bar',
        ]);

        $this->assertEquals(2, $foo->alt_updated_by);
        $this->assertNull($foo->updated_by);

        $foo->delete();

        $this->assertEquals(2, $foo->alt_deleted_by);
        $this->assertNull($foo->deleted_by);

        $foo->restore();
        $this->assertNull($foo->alt_deleted_by);
    }

    public function test_null_column_names_disable_userstamps(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithNullColumnNames();

        $this->assertNull($foo->created_by);
        $this->assertNull($foo->updated_by);

        $this->app['auth']->loginUsingId(2);

        $foo->update([
            'bar' => 'bar',
        ]);

        $this->assertNull($foo->updated_by);

        $foo->delete();

        $this->assertNull($foo->deleted_by);

        $foo->restore();
        $this->assertNull($foo->deleted_by);
    }

    public function test_created_by_and_updated_by_are_set_to_current_user_on_replicated_model(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFoo();

        $this->app['auth']->loginUsingId(2);

        $replica = $foo->replicate();
        $replica->save();

        $this->assertEquals(2, $replica->created_by);
        $this->assertEquals(2, $replica->updated_by);
    }

    public function test_created_by_and_updated_by_are_kept_on_replicated_model_when_user_is_not_present(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFoo();

        $this->app['auth']->logout();

        $replica = $foo->replicate();
        $replica->save();

        $this->assertEquals(1, $replica->created_by);
        $this->assertEquals(1, $replica->updated_by);
    }

    public function test_creator_and_editor_are_the_current_user_on_replicated_model(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFoo()->load('creator', 'editor');

        $this->app['auth']->loginUsingId(2);

        $replica = $foo->replicate();
        $replica->save();

        $this->assertEquals(2, $replica->creator->id);
        $this->assertEquals(2, $replica->editor->id);
    }

    public function test_updated_by_is_set_on_new_model_when_created_by_is_disabled(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithNullCreatedByColumnName();

        $this->assertNull($foo->created_by);
        $this->assertEquals(1, $foo->updated_by);
    }

    public function test_model_with_disabled_updated_by_can_be_created(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithNullUpdatedByColumnName();

        $this->assertEquals(1, $foo->created_by);
        $this->assertNull($foo->updated_by);
    }

    public function test_model_with_null_column_names_can_be_replicated(): void
    {
        $this->app['auth']->loginUsingId(1);

        $replica = $this->createFooWithNullColumnNames()->replicate();
        $replica->save();

        $this->assertTrue($replica->exists);
    }

    public function test_stop_userstamping_method_works(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithSoftDeletes();
        $foo->stopUserstamping();

        $this->app['auth']->loginUsingId(2);

        $foo->update([
            'bar' => 'bar',
        ]);

        $this->assertEquals(1, $foo->updated_by);

        $foo->delete();

        $this->assertNull($foo->deleted_by);
    }

    public function test_start_userstamping_method_works(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithSoftDeletes();
        $foo->stopUserstamping();
        $foo->startUserstamping();

        $this->app['auth']->loginUsingId(2);

        $foo->update([
            'bar' => 'bar',
        ]);

        $this->assertEquals(2, $foo->updated_by);

        $foo->delete();

        $this->assertEquals(2, $foo->deleted_by);
    }

    public function test_without_userstamping_method_works(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = Userstamps::withoutUserstamping(fn () => $this->createFoo());

        $this->assertNull($foo->created_by);
        $this->assertNull($foo->updated_by);

        $this->assertEquals(1, $this->createFoo()->created_by);
    }

    public function test_without_userstamping_method_works_when_restoring_model(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithSoftDeletes();
        $foo->delete();

        Userstamps::withoutUserstamping(fn () => $foo->restore());

        $this->assertEquals(1, $foo->deleted_by);
    }

    public function test_without_userstamping_method_works_when_replicating_model(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFoo();

        $replica = Userstamps::withoutUserstamping(fn () => $foo->replicate());

        $this->assertEquals(1, $replica->created_by);
        $this->assertEquals(1, $replica->updated_by);
    }

    public function test_without_userstamping_method_works_with_update_with_userstamps_method(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFoo();

        $this->app['auth']->loginUsingId(2);

        Userstamps::withoutUserstamping(fn () => Foo::where('bar', 'foo')->updateWithUserstamps([
            'bar' => 'bar',
        ]));

        $this->assertEquals('bar', $foo->fresh()->bar);
        $this->assertEquals(1, $foo->fresh()->updated_by);
    }

    public function test_without_userstamping_method_works_with_delete_with_userstamps_method(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithSoftDeletes();

        Userstamps::withoutUserstamping(fn () => FooWithSoftDeletes::where('bar', 'foo')->deleteWithUserstamps());

        $this->assertTrue($foo->fresh()->trashed());
        $this->assertNull($foo->fresh()->deleted_by);
    }

    public function test_without_userstamping_method_works_with_restore_with_userstamps_method(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithSoftDeletes();
        $foo->delete();

        Userstamps::withoutUserstamping(fn () => FooWithSoftDeletes::where('bar', 'foo')->restoreWithUserstamps());

        $this->assertFalse($foo->fresh()->trashed());
        $this->assertEquals(1, $foo->fresh()->deleted_by);
    }

    public function test_without_userstamping_method_can_be_nested(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = Userstamps::withoutUserstamping(function (): Foo {
            Userstamps::withoutUserstamping(fn () => $this->createFoo());

            return $this->createFoo();
        });

        $this->assertNull($foo->created_by);
    }

    public function test_userstamping_resumes_when_callback_throws(): void
    {
        $this->app['auth']->loginUsingId(1);

        $this->assertThrows(
            fn () => Userstamps::withoutUserstamping(fn () => throw new RuntimeException),
            RuntimeException::class
        );

        $this->assertEquals(1, $this->createFoo()->created_by);
    }

    public function test_creator_method_works(): void
    {
        $user = $this->app['auth']->loginUsingId(1);

        $foo = $this->createFoo();

        $this->assertEquals($user, $foo->creator);
    }

    public function test_creator_method_works_with_custom_user_model(): void
    {
        Userstamps::useUserModel(TestAdmin::class);

        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFoo();

        $this->assertInstanceOf(TestAdmin::class, $foo->creator);
    }

    public function test_user_model_is_resolved_from_auth_config_when_custom_user_model_is_removed(): void
    {
        Userstamps::useUserModel(TestAdmin::class);
        Userstamps::useUserModel(null);

        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFoo();

        $this->assertInstanceOf(TestUser::class, $foo->creator);
    }

    public function test_creator_method_works_when_model_overrides_user_class(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithCustomUserClass();

        $this->assertInstanceOf(TestAdmin::class, $foo->creator);
    }

    public function test_editor_method_works(): void
    {
        $user = $this->app['auth']->loginUsingId(1);

        $foo = $this->createFoo();

        $this->assertEquals($user, $foo->editor);
    }

    public function test_destroyer_method_works(): void
    {
        $user = $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithSoftDeletes();
        $foo->delete();

        $this->assertEquals($user, $foo->destroyer);
    }

    public function test_editor_and_destroyer_methods_work_with_custom_user_model(): void
    {
        $this->app['auth']->loginUsingId(1);

        Userstamps::useUserModel(TestAdmin::class);

        $foo = $this->createFooWithSoftDeletes();
        $foo->delete();

        $this->assertInstanceOf(TestAdmin::class, $foo->editor);
        $this->assertInstanceOf(TestAdmin::class, $foo->destroyer);
    }

    public function test_creator_editor_and_destroyer_methods_work_with_custom_column_names(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithCustomColumnNames();
        $foo->delete();

        $this->assertEquals(1, $foo->creator->id);
        $this->assertEquals(1, $foo->editor->id);
        $this->assertEquals(1, $foo->destroyer->id);
    }

    public function test_creator_method_throws_when_created_by_is_disabled(): void
    {
        $foo = $this->createFooWithNullCreatedByColumnName();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('[CREATED_BY]');

        $foo->creator();
    }

    public function test_editor_method_throws_when_updated_by_is_disabled(): void
    {
        $foo = $this->createFooWithNullUpdatedByColumnName();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('[UPDATED_BY]');

        $foo->editor();
    }

    public function test_destroyer_method_throws_when_deleted_by_is_disabled(): void
    {
        $foo = $this->createFooWithNullDeletedByColumnName();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('[DELETED_BY]');

        $foo->destroyer();
    }

    public function test_update_with_userstamps_method(): void
    {
        $this->app['auth']->loginUsingId(1);

        $this->createFoo();

        $this->app['auth']->loginUsingId(2);

        Foo::where('bar', 'foo')->updateWithUserstamps([
            'bar' => 'bar',
        ]);

        $this->assertEquals(2, Foo::first()->updated_by);
    }

    public function test_update_with_userstamps_method_keeps_updated_by_when_set_explicitly(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFoo();

        Foo::where('bar', 'foo')->updateWithUserstamps([
            'updated_by' => 2,
        ]);

        $this->assertEquals(2, $foo->fresh()->updated_by);
    }

    public function test_delete_with_userstamps_method(): void
    {
        $this->app['auth']->loginUsingId(1);

        $this->createFooWithSoftDeletes();

        $this->app['auth']->loginUsingId(2);

        FooWithSoftDeletes::where('bar', 'foo')->deleteWithUserstamps();

        $this->assertEquals(2, FooWithSoftDeletes::withTrashed()->first()->deleted_by);
    }

    public function test_delete_with_userstamps_method_doesnt_touch_updated_by(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithSoftDeletes();
        $updatedAt = $foo->updated_at;

        $this->app['auth']->loginUsingId(2);

        FooWithSoftDeletes::where('bar', 'foo')->deleteWithUserstamps();

        $foo = FooWithSoftDeletes::withTrashed()->first();

        $this->assertEquals(1, $foo->updated_by);
        $this->assertEquals(2, $foo->deleted_by);
    }

    public function test_restore_with_userstamps_method(): void
    {
        $this->app['auth']->loginUsingId(1);

        $this->createFooWithSoftDeletes()->delete();

        FooWithSoftDeletes::where('bar', 'foo')->restoreWithUserstamps();

        $foo = FooWithSoftDeletes::first();

        $this->assertNull($foo->deleted_at);
        $this->assertNull($foo->deleted_by);
    }

    public function test_userstamps_builder_methods_return_number_of_changed_models(): void
    {
        $this->app['auth']->loginUsingId(1);

        $this->createFooWithSoftDeletes();
        $this->createFooWithSoftDeletes();

        $this->assertEquals(2, FooWithSoftDeletes::where('bar', 'foo')->updateWithUserstamps([
            'bar' => 'bar',
        ]));
        $this->assertEquals(2, FooWithSoftDeletes::where('bar', 'bar')->deleteWithUserstamps());
        $this->assertEquals(2, FooWithSoftDeletes::where('bar', 'bar')->restoreWithUserstamps());
    }

    public function test_update_with_userstamps_method_works_when_updated_by_is_disabled(): void
    {
        $this->app['auth']->loginUsingId(1);

        $this->createFooWithNullColumnNames();

        FooWithNullColumnNames::where('bar', 'foo')->updateWithUserstamps([
            'bar' => 'bar',
        ]);

        $this->assertEquals('bar', FooWithNullColumnNames::first()->bar);
    }

    public function test_delete_with_userstamps_method_works_when_deleted_by_is_disabled(): void
    {
        $this->app['auth']->loginUsingId(1);

        $this->createFooWithNullColumnNames();

        FooWithNullColumnNames::where('bar', 'foo')->deleteWithUserstamps();

        $this->assertTrue(FooWithNullColumnNames::withTrashed()->first()->trashed());
    }

    public function test_restore_with_userstamps_method_works_when_deleted_by_is_disabled(): void
    {
        $this->app['auth']->loginUsingId(1);

        $this->createFooWithNullColumnNames()->delete();

        FooWithNullColumnNames::onlyTrashed()->restoreWithUserstamps();

        $this->assertFalse(FooWithNullColumnNames::first()->trashed());
    }

    public function test_delete_with_userstamps_method_works_on_child_model(): void
    {
        $this->app['auth']->loginUsingId(1);

        $this->createFoo();

        $foo = $this->createFooChildWithSoftDeletes();

        FooChildWithSoftDeletes::where('bar', 'foo')->deleteWithUserstamps();

        $this->assertEquals(1, $foo->fresh()->deleted_by);
    }

    public function test_delete_with_userstamps_method_runs_one_query_without_soft_deletes(): void
    {
        $this->app['auth']->loginUsingId(1);

        $this->createFoo();

        DB::enableQueryLog();

        Foo::where('bar', 'foo')->deleteWithUserstamps();

        $this->assertCount(1, DB::getQueryLog());
    }

    public function test_update_with_userstamps_method_does_not_change_updated_by_when_user_is_not_present(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFoo();

        $this->app['auth']->logout();

        Foo::where('bar', 'foo')->updateWithUserstamps([
            'bar' => 'bar',
        ]);

        $this->assertEquals('bar', $foo->fresh()->bar);
        $this->assertEquals(1, $foo->fresh()->updated_by);
    }

    public function test_delete_with_userstamps_method_runs_one_query_when_user_is_not_present(): void
    {
        $foo = $this->createFooWithSoftDeletes();

        DB::enableQueryLog();

        FooWithSoftDeletes::where('bar', 'foo')->deleteWithUserstamps();

        $this->assertCount(1, DB::getQueryLog());
        $this->assertTrue($foo->fresh()->trashed());
    }

    public function test_update_with_userstamps_method_qualifies_updated_by_when_query_has_a_join(): void
    {
        $this->app['auth']->loginUsingId(1);

        $queries = $this->pretendOnMySql(
            fn () => Foo::on('mysql')
                ->join('users', 'users.id', '=', 'foos.created_by')
                ->updateWithUserstamps([
                    'bar' => 'bar',
                ])
        );

        $this->assertStringContainsString('`foos`.`updated_by` = ', $queries[0]['query']);
    }

    public function test_update_with_userstamps_method_qualifies_updated_by_with_table_alias_when_query_has_a_join(): void
    {
        $this->app['auth']->loginUsingId(1);

        $queries = $this->pretendOnMySql(
            fn () => Foo::on('mysql')
                ->from('foos as f')
                ->join('users', 'users.id', '=', 'f.created_by')
                ->updateWithUserstamps([
                    'f.bar' => 'bar',
                ])
        );

        $this->assertStringContainsString('`f`.`updated_by` = ', $queries[0]['query']);
    }

    public function test_update_with_userstamps_method_sets_updated_by_once_when_query_has_a_join(): void
    {
        $this->app['auth']->loginUsingId(1);

        $queries = $this->pretendOnMySql(
            fn () => Foo::on('mysql')
                ->join('users', 'users.id', '=', 'foos.created_by')
                ->updateWithUserstamps([
                    'updated_by' => 2,
                ])
        );

        $this->assertEquals(1, substr_count($queries[0]['query'], '`updated_by` = '));
    }

    public function test_update_with_userstamps_method_keeps_updated_by_when_set_explicitly_with_table_name(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFoo();

        Foo::where('bar', 'foo')->updateWithUserstamps([
            'foos.updated_by' => 2,
        ]);

        $this->assertEquals(2, $foo->fresh()->updated_by);
    }

    public function test_update_with_userstamps_method_keeps_updated_by_when_set_explicitly_and_query_has_a_join(): void
    {
        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFoo();

        Foo::join('users', 'users.id', '=', 'foos.created_by')->updateWithUserstamps([
            'foos.updated_by' => 2,
        ]);

        $this->assertEquals(2, $foo->fresh()->updated_by);
    }

    public function test_delete_with_userstamps_method_qualifies_deleted_by_when_query_has_a_join(): void
    {
        $this->app['auth']->loginUsingId(1);

        $queries = $this->pretendOnMySql(
            fn () => FooWithSoftDeletes::on('mysql')
                ->join('users', 'users.id', '=', 'foos.created_by')
                ->deleteWithUserstamps()
        );

        $this->assertStringContainsString('`foos`.`deleted_by` = ', $queries[0]['query']);
    }

    public function test_restore_with_userstamps_method_qualifies_columns_when_query_has_a_join(): void
    {
        $queries = $this->pretendOnMySql(
            fn () => FooWithSoftDeletes::on('mysql')
                ->join('users', 'users.id', '=', 'foos.created_by')
                ->restoreWithUserstamps()
        );

        $this->assertStringContainsString('`foos`.`deleted_at` = ', $queries[0]['query']);
        $this->assertStringContainsString('`foos`.`deleted_by` = ', $queries[0]['query']);
    }

    public function test_builder_method_works_with_custom_column_names(): void
    {
        $this->app['auth']->loginUsingId(1);

        $this->createFooWithCustomColumnNames();

        $this->app['auth']->loginUsingId(2);

        FooWithCustomColumnNames::where('bar', 'foo')->updateWithUserstamps([
            'bar' => 'bar',
        ]);

        FooWithCustomColumnNames::where('bar', 'bar')->deleteWithUserstamps();

        $foo = FooWithCustomColumnNames::withTrashed()->where('bar', 'bar')->first();

        $this->assertNull($foo->updated_by);
        $this->assertNull($foo->deleted_by);
        $this->assertEquals(2, $foo->alt_updated_by);
        $this->assertEquals(2, $foo->alt_deleted_by);
    }

    public function test_values_are_overridden_when_using_resolve_callback(): void
    {
        Userstamps::resolveUsing(fn () => 'bar');

        $this->app['auth']->loginUsingId(1);

        $foo = $this->createFooWithSoftDeletes();

        $this->assertEquals('bar', $foo->created_by);
        $this->assertEquals('bar', $foo->updated_by);

        $foo->delete();

        $this->assertEquals('bar', $foo->deleted_by);
    }

    public function test_userstamps_builder_methods_use_resolve_callback(): void
    {
        $foo = $this->createFooWithSoftDeletes();

        Userstamps::resolveUsing(fn () => 2);

        FooWithSoftDeletes::where('bar', 'foo')->updateWithUserstamps([
            'bar' => 'bar',
        ]);
        FooWithSoftDeletes::where('bar', 'bar')->deleteWithUserstamps();

        $this->assertEquals(2, $foo->fresh()->updated_by);
        $this->assertEquals(2, $foo->fresh()->deleted_by);
    }

    public function test_user_is_resolved_from_auth_when_resolve_callback_is_removed(): void
    {
        Userstamps::resolveUsing(fn () => 'bar');
        Userstamps::resolveUsing(null);

        $this->app['auth']->loginUsingId(1);

        $this->assertEquals(1, $this->createFoo()->created_by);
    }

    public function test_models_saved_by_queued_job_are_stamped_with_user_who_dispatched_it(): void
    {
        $this->app['auth']->loginUsingId(1);

        dispatch(new CreateFooJob);

        $this->app['auth']->logout();

        $this->artisan('queue:work', ['--once' => true]);

        $this->assertEquals(1, Foo::first()->created_by);
    }

    public function test_models_saved_by_job_dispatched_from_queued_job_are_stamped_with_user_who_dispatched_the_first_job(): void
    {
        $this->app['auth']->loginUsingId(1);

        dispatch(new DispatchCreateFooJob);

        $this->app['auth']->logout();

        $this->artisan('queue:work', ['--once' => true]);
        $this->artisan('queue:work', ['--once' => true]);

        $this->assertEquals(1, Foo::first()->created_by);
    }

    public function test_models_saved_by_queued_job_are_not_stamped_when_user_was_not_present(): void
    {
        $this->app['auth']->loginUsingId(1);

        dispatch(new CreateFooJob);

        $this->app['auth']->logout();

        dispatch(new CreateFooJob);

        $this->artisan('queue:work', ['--once' => true]);
        $this->artisan('queue:work', ['--once' => true]);

        $this->assertEquals([1, null], Foo::orderBy('id')->pluck('created_by')->all());
    }

    public function test_models_saved_by_queued_job_are_stamped_with_user_authenticated_in_job(): void
    {
        $this->app['auth']->loginUsingId(1);

        dispatch(new CreateFooJob);

        $this->app['auth']->loginUsingId(2);

        $this->artisan('queue:work', ['--once' => true]);

        $this->assertEquals(2, Foo::first()->created_by);
    }

    public function test_queued_job_is_given_user_from_resolve_callback(): void
    {
        $this->app['auth']->loginUsingId(1);

        Userstamps::resolveUsing(fn () => auth()->check() ? 2 : null);

        dispatch(new CreateFooJob);

        $this->app['auth']->logout();

        $this->artisan('queue:work', ['--once' => true]);

        $this->assertEquals(2, Foo::first()->created_by);
    }

    public function test_queued_job_is_given_user_from_another_guard(): void
    {
        $this->app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'users']);

        Userstamps::resolveUsing(fn () => auth('admin')->id());

        $this->app['auth']->guard('admin')->loginUsingId(2);

        dispatch(new CreateFooJob);

        $this->app['auth']->guard('admin')->logout();

        $this->artisan('queue:work', ['--once' => true]);

        $this->assertEquals(2, Foo::first()->created_by);
    }

    public function test_job_can_be_dispatched_when_resolve_callback_throws(): void
    {
        Userstamps::resolveUsing(fn () => throw new RuntimeException);

        dispatch(new CreateFooJob);

        $this->assertEquals(1, DB::table('jobs')->count());
    }

    public function test_job_can_be_dispatched_when_default_guard_is_not_configured(): void
    {
        $this->app['config']->set('auth.defaults.guard', 'missing');

        dispatch(new CreateFooJob);

        $this->assertEquals(1, DB::table('jobs')->count());
    }

    public function test_user_can_be_resolved_when_request_guard_dispatches_job(): void
    {
        $this->app['config']->set('auth.guards.token', ['driver' => 'token-request']);
        $this->app['config']->set('auth.defaults.guard', 'token');

        $this->app['auth']->viaRequest('token-request', function () {
            dispatch(new CreateFooJob);

            return TestUser::find(1);
        });

        $this->assertEquals(1, $this->app['auth']->id());
    }

    public function test_queued_job_is_given_user_from_request_guard_when_user_was_not_resolved(): void
    {
        $this->app['config']->set('auth.guards.token', ['driver' => 'token-request']);
        $this->app['config']->set('auth.defaults.guard', 'token');

        $this->app['auth']->viaRequest('token-request', fn () => TestUser::find(1));

        dispatch(new CreateFooJob);

        $this->app['config']->set('auth.defaults.guard', 'web');

        $this->artisan('queue:work', ['--once' => true]);

        $this->assertEquals(1, Foo::first()->created_by);
    }

    public function test_user_can_be_resolved_when_resolve_callback_uses_request_guard_that_dispatches_job(): void
    {
        $this->app['config']->set('auth.guards.token', ['driver' => 'token-request']);

        $this->app['auth']->viaRequest('token-request', function () {
            dispatch(new CreateFooJob);

            return TestUser::find(1);
        });

        Userstamps::resolveUsing(fn () => auth('token')->id());

        $this->assertEquals(1, $this->createFoo()->created_by);
    }

    public function test_models_saved_by_nested_queued_job_are_stamped_when_user_has_binary_id(): void
    {
        $binaryId = hex2bin('ff00fe80c1d2e3f4a5b6c7d8e9fafbfc');

        Userstamps::resolveUsing(fn () => $binaryId);

        dispatch(new DispatchCreateFooJob);

        Userstamps::resolveUsing(null);

        $this->artisan('queue:work', ['--once' => true]);
        $this->artisan('queue:work', ['--once' => true]);

        $this->assertEquals($binaryId, Foo::first()->created_by);
    }

    public function test_user_is_not_kept_after_sync_job(): void
    {
        $this->app['auth']->loginUsingId(1);

        dispatch_sync(new CreateFooJob);

        $this->app['auth']->logout();

        $this->assertEquals(1, Foo::first()->created_by);
        $this->assertNull($this->createFoo()->created_by);
    }

    public function test_user_who_dispatched_queued_job_is_kept_after_sync_job(): void
    {
        $this->app['auth']->loginUsingId(1);

        dispatch(new DispatchSyncCreateFooJob);

        $this->app['auth']->logout();

        $this->artisan('queue:work', ['--once' => true]);

        $this->assertEquals([1, 1], Foo::pluck('created_by')->all());
    }

    public function test_it_can_add_userstamps_columns()
    {
        Schema::create('userstampable', function (Blueprint $table) {
            $table->id();
            $table->userstamps();
        });

        $colummns = Schema::getColumnListing('userstampable');

        $this->assertContains('created_by', $colummns);
        $this->assertContains('updated_by', $colummns);
    }

    public function test_it_can_add_userstamps_soft_delete_column()
    {
        Schema::create('userstampable', function (Blueprint $table) {
            $table->id();
            $table->userstampSoftDeletes();
        });

        $colummns = Schema::getColumnListing('userstampable');

        $this->assertContains('deleted_by', $colummns);
    }

    public function test_it_can_drop_userstamps_columns()
    {
        Schema::create('userstampable', function (Blueprint $table) {
            $table->id();
            $table->userstamps();
        });

        Schema::table('userstampable', function (Blueprint $table) {
            $table->dropUserstamps();
        });

        $colummns = Schema::getColumnListing('userstampable');

        $this->assertNotContains('created_by', $colummns);
        $this->assertNotContains('updated_by', $colummns);
    }

    public function test_it_can_drop_userstamps_soft_delete_column()
    {
        Schema::create('userstampable', function (Blueprint $table) {
            $table->id();
            $table->userstampSoftDeletes();
        });

        Schema::table('userstampable', function (Blueprint $table) {
            $table->dropUserstampSoftDeletes();
        });

        $colummns = Schema::getColumnListing('userstampable');

        $this->assertNotContains('deleted_by', $colummns);
    }

    public function test_it_can_add_userstamps_columns_with_custom_names(): void
    {
        Schema::create('userstampable', function (Blueprint $table) {
            $table->id();
            $table->userstamps('alt_created_by', 'alt_updated_by');
        });

        $columns = Schema::getColumnListing('userstampable');

        $this->assertContains('alt_created_by', $columns);
        $this->assertContains('alt_updated_by', $columns);
    }

    public function test_it_can_add_userstamps_soft_delete_column_with_custom_name(): void
    {
        Schema::create('userstampable', function (Blueprint $table) {
            $table->id();
            $table->userstampSoftDeletes('alt_deleted_by');
        });

        $this->assertContains('alt_deleted_by', Schema::getColumnListing('userstampable'));
    }

    public function test_it_can_drop_userstamps_columns_with_custom_names(): void
    {
        Schema::create('userstampable', function (Blueprint $table) {
            $table->id();
            $table->userstamps('alt_created_by', 'alt_updated_by');
        });

        Schema::table('userstampable', function (Blueprint $table) {
            $table->dropUserstamps('alt_created_by', 'alt_updated_by');
        });

        $columns = Schema::getColumnListing('userstampable');

        $this->assertNotContains('alt_created_by', $columns);
        $this->assertNotContains('alt_updated_by', $columns);
    }

    public function test_it_can_drop_userstamps_soft_delete_column_with_custom_name(): void
    {
        Schema::create('userstampable', function (Blueprint $table) {
            $table->id();
            $table->userstampSoftDeletes('alt_deleted_by');
        });

        Schema::table('userstampable', function (Blueprint $table) {
            $table->dropUserstampSoftDeletes('alt_deleted_by');
        });

        $this->assertNotContains('alt_deleted_by', Schema::getColumnListing('userstampable'));
    }

    public function test_it_can_add_userstamps_uuid_columns(): void
    {
        Schema::create('userstampable', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuidUserstamps();
        });

        $colummns = Schema::getColumnListing('userstampable');

        $this->assertContains('created_by', $colummns);
        $this->assertContains('updated_by', $colummns);
    }

    public function test_it_can_add_userstamps_uuid_soft_delete_column(): void
    {
        Schema::create('userstampable', function (Blueprint $table) {
            $table->id();
            $table->uuidUserstampSoftDeletes();
        });

        $colummns = Schema::getColumnListing('userstampable');

        $this->assertContains('deleted_by', $colummns);
    }

    public function test_it_can_drop_userstamps_uuid_columns(): void
    {
        Schema::create('userstampable', function (Blueprint $table) {
            $table->id();
            $table->uuidUserstamps();
        });

        Schema::table('userstampable', function (Blueprint $table) {
            $table->dropUserstamps();
        });

        $colummns = Schema::getColumnListing('userstampable');

        $this->assertNotContains('created_by', $colummns);
        $this->assertNotContains('updated_by', $colummns);
    }

    public function test_it_can_drop_userstamps_uuid_soft_delete_column(): void
    {
        Schema::create('userstampable', function (Blueprint $table) {
            $table->id();
            $table->uuidUserstampSoftDeletes();
        });

        Schema::table('userstampable', function (Blueprint $table) {
            $table->dropUserstampSoftDeletes();
        });

        $colummns = Schema::getColumnListing('userstampable');

        $this->assertNotContains('deleted_by', $colummns);
    }

    public function test_it_can_add_userstamps_uuid_columns_with_custom_names(): void
    {
        Schema::create('userstampable', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuidUserstamps('alt_created_by', 'alt_updated_by');
            $table->uuidUserstampSoftDeletes('alt_deleted_by');
        });

        $columns = Schema::getColumnListing('userstampable');

        $this->assertContains('alt_created_by', $columns);
        $this->assertContains('alt_updated_by', $columns);
        $this->assertContains('alt_deleted_by', $columns);
    }

    public function test_it_can_add_userstamps_uuid_columns_with_original_method_name(): void
    {
        Schema::create('userstampable', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->userstampsUuid();
            $table->userstampsUuid('alt_created_by', 'alt_updated_by');
        });

        $columns = Schema::getColumnListing('userstampable');

        $this->assertContains('created_by', $columns);
        $this->assertContains('updated_by', $columns);
        $this->assertContains('alt_created_by', $columns);
        $this->assertContains('alt_updated_by', $columns);
    }

    public function test_it_can_add_userstamps_uuid_soft_delete_column_with_original_method_name(): void
    {
        Schema::create('userstampable', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->userstampsUuidSoftDeletes();
            $table->userstampsUuidSoftDeletes('alt_deleted_by');
        });

        $columns = Schema::getColumnListing('userstampable');

        $this->assertContains('deleted_by', $columns);
        $this->assertContains('alt_deleted_by', $columns);
    }

    public function test_it_can_drop_userstamps_uuid_columns_with_original_method_name(): void
    {
        Schema::create('userstampable', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuidUserstamps();
            $table->uuidUserstamps('alt_created_by', 'alt_updated_by');
        });

        Schema::table('userstampable', function (Blueprint $table) {
            $table->dropUserstampsUuid();
            $table->dropUserstampsUuid('alt_created_by', 'alt_updated_by');
        });

        $columns = Schema::getColumnListing('userstampable');

        $this->assertNotContains('created_by', $columns);
        $this->assertNotContains('updated_by', $columns);
        $this->assertNotContains('alt_created_by', $columns);
        $this->assertNotContains('alt_updated_by', $columns);
    }

    public function test_it_can_drop_userstamps_uuid_soft_delete_column_with_original_method_name(): void
    {
        Schema::create('userstampable', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuidUserstampSoftDeletes();
            $table->uuidUserstampSoftDeletes('alt_deleted_by');
        });

        Schema::table('userstampable', function (Blueprint $table) {
            $table->dropUserstampsUuidSoftDeletes();
            $table->dropUserstampsUuidSoftDeletes('alt_deleted_by');
        });

        $columns = Schema::getColumnListing('userstampable');

        $this->assertNotContains('deleted_by', $columns);
        $this->assertNotContains('alt_deleted_by', $columns);
    }

    public function test_it_can_add_userstamps_ulid_columns(): void
    {
        Schema::create('userstampable', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulidUserstamps();
        });

        $columns = Schema::getColumnListing('userstampable');

        $this->assertContains('created_by', $columns);
        $this->assertContains('updated_by', $columns);
    }

    public function test_it_can_add_userstamps_ulid_soft_delete_column(): void
    {
        Schema::create('userstampable', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulidUserstampSoftDeletes();
        });

        $this->assertContains('deleted_by', Schema::getColumnListing('userstampable'));
    }

    public function test_it_can_add_userstamps_ulid_columns_with_custom_names(): void
    {
        Schema::create('userstampable', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulidUserstamps('alt_created_by', 'alt_updated_by');
            $table->ulidUserstampSoftDeletes('alt_deleted_by');
        });

        $columns = Schema::getColumnListing('userstampable');

        $this->assertContains('alt_created_by', $columns);
        $this->assertContains('alt_updated_by', $columns);
        $this->assertContains('alt_deleted_by', $columns);
    }

    public function test_userstamps_columns_use_id_uuid_and_ulid_types(): void
    {
        $queries = $this->pretendOnMySql(
            fn () => Schema::connection('mysql')->create('userstampable', function (Blueprint $table) {
                $table->userstamps('id_created_by', 'id_updated_by');
                $table->userstampSoftDeletes('id_deleted_by');
                $table->uuidUserstamps('uuid_created_by', 'uuid_updated_by');
                $table->uuidUserstampSoftDeletes('uuid_deleted_by');
                $table->ulidUserstamps('ulid_created_by', 'ulid_updated_by');
                $table->ulidUserstampSoftDeletes('ulid_deleted_by');
            })
        );

        foreach (['created_by', 'updated_by', 'deleted_by'] as $column) {
            $this->assertStringContainsString('`id_'.$column.'` bigint unsigned null', $queries[0]['query']);
            $this->assertStringContainsString('`uuid_'.$column.'` char(36) null', $queries[0]['query']);
            $this->assertStringContainsString('`ulid_'.$column.'` char(26) null', $queries[0]['query']);
        }
    }
}

class Foo extends Model
{
    use UserstampsTrait;

    public $timestamps = false;

    protected $table = 'foos';

    protected $guarded = [];
}

class FooChildWithSoftDeletes extends Foo
{
    use SoftDeletes;
}

class FooWithSoftDeletes extends Model
{
    use SoftDeletes, UserstampsTrait;

    protected $table = 'foos';

    protected $guarded = [];
}

class FooWithCustomColumnNames extends Model
{
    use SoftDeletes, UserstampsTrait;

    protected $table = 'foos';

    protected $guarded = [];

    const CREATED_BY = 'alt_created_by';

    const UPDATED_BY = 'alt_updated_by';

    const DELETED_BY = 'alt_deleted_by';
}

class FooWithCustomUserClass extends Model
{
    use UserstampsTrait;

    protected $table = 'foos';

    protected $guarded = [];

    protected function getUserClass(): string
    {
        return TestAdmin::class;
    }
}

class FooWithDeletedByAccessor extends Model
{
    use SoftDeletes, UserstampsTrait;

    protected $table = 'foos';

    protected $guarded = [];

    public function getDeletedByAttribute(?int $deletedBy): ?string
    {
        return is_null($deletedBy) ? null : 'user-'.$deletedBy;
    }
}

class FooWithMissingDeletedByColumn extends Model
{
    use SoftDeletes, UserstampsTrait;

    protected $table = 'foos';

    protected $guarded = [];

    const DELETED_BY = 'missing_deleted_by';
}

class FooWithNullCreatedByColumnName extends Model
{
    use UserstampsTrait;

    protected $table = 'foos';

    protected $guarded = [];

    const CREATED_BY = null;
}

class FooWithNullUpdatedByColumnName extends Model
{
    use UserstampsTrait;

    protected $table = 'foos';

    protected $guarded = [];

    const UPDATED_BY = null;
}

class FooWithNullDeletedByColumnName extends Model
{
    use SoftDeletes, UserstampsTrait;

    protected $table = 'foos';

    protected $guarded = [];

    const DELETED_BY = null;
}

class FooWithNullColumnNames extends Model
{
    use SoftDeletes, UserstampsTrait;

    protected $table = 'foos';

    protected $guarded = [];

    const CREATED_BY = null;

    const UPDATED_BY = null;

    const DELETED_BY = null;
}

class TestAdmin extends Authenticatable
{
    public $timestamps = false;

    protected $table = 'users';

    protected $guarded = [];
}

class TestUser extends Authenticatable
{
    public $timestamps = false;

    protected $table = 'users';

    protected $guarded = [];
}

class CreateFooJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        Foo::create([
            'bar' => 'foo',
        ]);
    }
}

class DispatchCreateFooJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        dispatch(new CreateFooJob);
    }
}

class DispatchSyncCreateFooJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        dispatch_sync(new CreateFooJob);

        Foo::create([
            'bar' => 'foo',
        ]);
    }
}
