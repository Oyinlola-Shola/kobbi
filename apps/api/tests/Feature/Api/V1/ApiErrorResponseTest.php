<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Enums\PlatformPermission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ApiErrorResponseTest extends TestCase
{
    use RefreshDatabase;

    public function test_forbidden_api_requests_use_the_shared_error_envelope(): void
    {
        $actor = User::factory()->create();
        $target = User::factory()->create();
        Sanctum::actingAs($actor);

        $this->postJson('/api/v1/administration/administrators/'.$target->id.'/permissions', [
            'permission' => PlatformPermission::CatalogueManage->value,
            'reason' => 'Attempt unauthorized permission grant',
        ])->assertForbidden()->assertApiErrorCode('PERMISSION_DENIED');
    }
}
