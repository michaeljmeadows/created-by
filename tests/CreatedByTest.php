<?php

declare(strict_types=1);

namespace michaeljmeadows\Traits\Tests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use michaeljmeadows\Traits\CreatedBy;
use Orchestra\Testbench\TestCase;

class CreatedByTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['auth.providers.users.model' => TestUser::class]);

        Schema::create('users', function (Blueprint $table) {
            $table->id();
        });
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('created_by')->nullable();
            $table->foreignId('updated_by')->nullable();
            $table->foreignId('deleted_by')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function test_it_records_the_creator(): void
    {
        $user = $this->login();

        $post = Post::create(['title' => 'One']);

        $this->assertSame($user->id, $post->fresh()->created_by);
        $this->assertNull($post->fresh()->updated_by);
    }

    public function test_it_keeps_an_explicit_creator(): void
    {
        $other = TestUser::create();
        $this->login();

        $post = Post::create(['title' => 'One', 'created_by' => $other->id]);

        $this->assertSame($other->id, $post->fresh()->created_by);
    }

    public function test_it_records_the_latest_updater(): void
    {
        $post = Post::create(['title' => 'One']);

        $this->login();
        $post->update(['title' => 'Two']);
        $second = $this->login();
        $post->update(['title' => 'Three']);

        $this->assertSame($second->id, $post->fresh()->updated_by);
    }

    public function test_it_keeps_an_explicit_updater(): void
    {
        $other = TestUser::create();
        $post = Post::create(['title' => 'One']);

        $this->login();
        $post->update(['title' => 'Two', 'updated_by' => $other->id]);

        $this->assertSame($other->id, $post->fresh()->updated_by);
    }

    public function test_it_keeps_the_last_updater_when_nobody_is_logged_in(): void
    {
        $post = Post::create(['title' => 'One']);
        $user = $this->login();
        $post->update(['title' => 'Two']);

        Auth::logout();
        $post->update(['title' => 'Three']);

        $this->assertSame($user->id, $post->fresh()->updated_by);
    }

    public function test_it_records_the_deleter(): void
    {
        $post = Post::create(['title' => 'One']);
        $user = $this->login();

        $post->delete();

        $this->assertSoftDeleted($post);
        $this->assertSame($user->id, $post->fresh()->deleted_by);
    }

    public function test_relationships_use_the_configured_user_model(): void
    {
        $user = $this->login();
        $post = Post::create(['title' => 'One']);
        $post->update(['title' => 'Two']);
        $post->delete();

        $this->assertInstanceOf(TestUser::class, $post->createdBy);
        $this->assertTrue($user->is($post->createdBy));
        $this->assertTrue($user->is($post->updatedBy));
        $this->assertTrue($user->is($post->deletedBy));
    }

    private function login(): TestUser
    {
        $user = TestUser::create();
        $this->actingAs($user);

        return $user;
    }
}

class TestUser extends User
{
    public $timestamps = false;

    protected $table = 'users';
}

class Post extends Model
{
    use CreatedBy;
    use SoftDeletes;

    protected $guarded = [];
}
