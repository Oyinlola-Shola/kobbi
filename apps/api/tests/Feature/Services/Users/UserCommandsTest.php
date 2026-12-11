<?php

declare(strict_types=1);

namespace Tests\Feature\Services\Users;

use App\Exceptions\EmailAddressAlreadyRegisteredException;
use App\Models\User;
use App\Services\Users\Commands\CreateUserCommand;
use App\Services\Users\Commands\DeleteUserCommand;
use App\Services\Users\Commands\UpdateUserCommand;
use App\Services\Users\Dtos\CreateUserData;
use App\Services\Users\Dtos\UpdateUserData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

final class UserCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_user_stores_a_normalized_email_hashed_password_and_uuid(): void
    {
        $user = $this->app->make(CreateUserCommand::class)->createUser(
            new CreateUserData('Ada Obi', '  Ada@Example.COM ', 'correct-horse-battery-staple'),
        );

        $this->assertTrue(Str::isUuid($user->id));
        $this->assertSame('ada@example.com', $user->email);
        $this->assertTrue(Hash::check('correct-horse-battery-staple', $user->password));
    }

    public function test_create_user_rejects_an_email_address_that_is_already_registered(): void
    {
        User::factory()->create(['email' => 'ada@example.com']);

        $this->expectException(EmailAddressAlreadyRegisteredException::class);

        $this->app->make(CreateUserCommand::class)->createUser(
            new CreateUserData('Another Ada', 'ADA@example.com', 'another-password'),
        );
    }

    public function test_update_user_changes_only_provided_fields_and_resets_verification_on_email_change(): void
    {
        $user = User::factory()->create(['name' => 'Ada Obi', 'email' => 'ada@example.com']);

        $updatedUser = $this->app->make(UpdateUserCommand::class)->updateUser(
            $user,
            new UpdateUserData(emailAddress: 'ada.new@example.com'),
        );

        $this->assertSame('Ada Obi', $updatedUser->name);
        $this->assertSame('ada.new@example.com', $updatedUser->email);
        $this->assertNull($updatedUser->email_verified_at);
    }

    public function test_update_user_rejects_an_email_address_owned_by_another_user(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create(['email' => 'ada@example.com']);

        $this->expectException(EmailAddressAlreadyRegisteredException::class);

        $this->app->make(UpdateUserCommand::class)->updateUser($user, new UpdateUserData(emailAddress: 'taken@example.com'));
    }

    public function test_delete_user_removes_the_user_and_revokes_api_tokens(): void
    {
        $user = User::factory()->create();
        $user->createToken('mobile');

        $this->app->make(DeleteUserCommand::class)->deleteUser($user);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
