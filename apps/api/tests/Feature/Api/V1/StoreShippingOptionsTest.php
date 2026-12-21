<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreShippingOptionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_configure_and_disable_shipping_options(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data.id');
        $path = '/api/v1/stores/'.$store.'/shipping-options';
        $id = $this->putJson($path, ['options' => [
            ['name' => 'Local delivery', 'price' => ['amountMinor' => 50000, 'currency' => 'NGN']],
        ]])->assertOk()->json('data.0.id');
        $this->getJson($path)->assertOk()->assertJsonPath('data.0.id', $id);
        $this->putJson($path, ['options' => []])->assertOk()->assertJsonPath('data.0.isActive', false);
    }
}
