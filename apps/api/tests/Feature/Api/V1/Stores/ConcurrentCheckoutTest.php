<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Stores;

use App\Models\Cart;
use App\Models\User;
use App\Models\UserAddress;
use App\Services\Checkouts\Commands\CreateCheckoutCommand;
use App\Types\CheckoutSelection;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Throwable;

final class ConcurrentCheckoutTest extends TestCase
{
    use DatabaseMigrations;
    use CheckoutFixtures;

    public function test_two_buyers_cannot_checkout_the_last_unit(): void
    {
        if (! function_exists('pcntl_fork')) {
            $this->markTestSkipped('Process control is required for concurrent checkout testing.');
        }
        [$buyer, $other, $store, $cart, $address, $option, $variant] = $this->fixture();
        $this->enableEligibility();
        $cart->items()->update(['quantity' => 1]);
        DB::table('inventory_items')->where('product_variant_id', $variant->id)->update(['quantity_on_hand' => 1]);
        $secondCart = Cart::query()->create(['user_id' => $other->id, 'store_id' => $store->id]);
        $secondCart->items()->create(['store_id' => $store->id, 'product_variant_id' => $variant->id,
            'quantity' => 1, 'price_at_add_minor' => 1200, 'currency_at_add' => 'NGN']);
        $secondAddress = UserAddress::query()->create([...$address->only(['recipient_name', 'phone_number', 'address_line_1',
            'city', 'region', 'country_code']), 'user_id' => $other->id]);
        $children = [];
        foreach ([[$buyer, $cart, $address], [$other, $secondCart, $secondAddress]] as [$user, $buyerCart, $buyerAddress]) {
            $sockets = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
            $process = pcntl_fork();
            if ($process === -1) {
                $this->fail('Unable to start a checkout process.');
            }
            if ($process === 0) {
                fclose($sockets[0]);
                $this->checkoutInChild($sockets[1], $user->id, $buyerCart->id, $buyerAddress->id, $option->id);
            }
            fclose($sockets[1]);
            $children[] = [$process, $sockets[0]];
        }
        foreach ($children as [, $socket]) {
            $this->assertSame("ready\n", fgets($socket));
        }
        foreach ($children as [, $socket]) {
            fwrite($socket, "start\n");
            fflush($socket);
        }
        $results = [];
        foreach ($children as [$process, $socket]) {
            $results[] = trim((string) fgets($socket));
            fclose($socket);
            pcntl_waitpid($process, $status);
            $this->assertSame(0, pcntl_wexitstatus($status));
        }
        sort($results);
        $this->assertSame(['created', 'rejected'], $results);
        DB::purge();
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('stock_reservations', 1);
        $this->assertDatabaseHas('inventory_items', ['product_variant_id' => $variant->id,
            'quantity_on_hand' => 1, 'quantity_reserved' => 1]);
    }

    private function checkoutInChild($socket, string $userId, string $cartId, string $addressId, string $optionId): never
    {
        fwrite($socket, "ready\n");
        fflush($socket);
        fgets($socket);
        DB::purge();
        try {
            $user = User::query()->findOrFail($userId);
            app(CreateCheckoutCommand::class)->createCheckout($user, new CheckoutSelection($cartId, $addressId, $optionId, 'checkout'));
            fwrite($socket, "created\n");
        } catch (ValidationException) {
            fwrite($socket, "rejected\n");
        } catch (Throwable) {
            fwrite($socket, "unexpected\n");
        }
        fflush($socket);
        fclose($socket);
        exit(0);
    }
}
