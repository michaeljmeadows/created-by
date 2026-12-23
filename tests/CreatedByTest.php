<?php

declare(strict_types=1);

namespace michaeljmeadows\Traits\Tests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Schema;
use michaeljmeadows\Traits\CreatedBy;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Test;

class CreatedByTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['auth.providers.users.model' => TestUser::class]);

        Schema::create('users', static function (Blueprint $table): void {
            $table->id();
        });
        Schema::create('posts', static function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->foreignId('created_by')->nullable();
            $table->foreignId('updated_by')->nullable();
            $table->foreignId('deleted_by')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    #[Test]
    public function it_records_the_creator(): void
    {
        $user = $this->login();

        $post = Post::create(['title' => 'One']);

        $this->assertSame($user->id, $post->fresh()?->created_by);
        $this->assertNull($post->fresh()->updated_by);
    }

    #[Test]
    public function it_keeps_an_explicit_creator(): void
    {
        $other = TestUser::create();
        $this->login();

        $post = Post::create(['title' => 'One', 'created_by' => $other->id]);

        $this->assertSame($other->id, $post->fresh()?->created_by);
    }

    #[Test]
    public function it_records_the_latest_updater(): void
    {
        $post = Post::create(['title' => 'One']);

        $this->login();
        $post->update(['title' => 'Two']);
        $second = $this->login();
        $post->update(['title' => 'Three']);

        $this->assertSame($second->id, $post->fresh()?->updated_by);
    }

    #[Test]
    public function it_keeps_an_explicit_updater(): void
    {
        $other = TestUser::create();
        $post = Post::create(['title' => 'One']);

        $this->login();
        $post->update(['title' => 'Two', 'updated_by' => $other->id]);

        $this->assertSame($other->id, $post->fresh()?->updated_by);
    }

    #[Test]
    public function it_keeps_the_last_updater_when_nobody_is_logged_in(): void
    {
        $post = Post::create(['title' => 'One']);
        $user = $this->login();
        $post->update(['title' => 'Two']);

        auth()->logout();
        $post->update(['title' => 'Three']);

        $this->assertSame($user->id, $post->fresh()?->updated_by);
    }

    #[Test]
    public function it_records_the_deleter(): void
    {
        $post = Post::create(['title' => 'One']);
        $user = $this->login();

        $post->delete();

        $this->assertSoftDeleted($post);
        $this->assertSame($user->id, $post->fresh()?->deleted_by);
    }

    #[Test]
    public function relationships_use_the_configured_user_model(): void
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

    protected function login(): TestUser
    {
        $user = TestUser::create();
        $this->actingAs($user);

        return $user;
    }
}

/**
 * @property int $id
 */
class TestUser extends User
{
    public $timestamps = false;

    protected $table = 'users';
}

/**
 * @property int|string|null $created_by
 * @property int|string|null $updated_by
 * @property int|string|null $deleted_by
 * @property-read TestUser|null $createdBy
 * @property-read TestUser|null $updatedBy
 * @property-read TestUser|null $deletedBy
 */
class Post extends Model
{
    use CreatedBy;
    use SoftDeletes;

    protected $guarded = [];
}
