<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DeliveryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_prepared_delivery_is_assigned_to_the_nearest_online_driver_and_tracked_by_customer(): void
    {
        $restaurant = Restaurant::create([
            'name' => 'Restaurant GPS',
            'slug' => 'restaurant-gps',
            'latitude' => 36.8065,
            'longitude' => 10.1815,
        ]);
        $manager = User::factory()->create([
            'role' => 'restaurant',
            'restaurant_id' => $restaurant->id,
            'active' => true,
        ]);
        $nearestDriver = User::factory()->create([
            'role' => 'driver',
            'active' => true,
            'available' => true,
            'latitude' => 36.8070,
            'longitude' => 10.1820,
            'last_seen_at' => now(),
            'location_updated_at' => now(),
        ]);
        User::factory()->create([
            'role' => 'driver',
            'active' => true,
            'available' => true,
            'latitude' => 36.8500,
            'longitude' => 10.2300,
            'last_seen_at' => now(),
            'location_updated_at' => now(),
        ]);
        $order = $this->createDeliveryOrder($restaurant, 'preparing');

        $this->actingAs($manager)
            ->patch(route('restaurant.orders.status', $order), ['status' => 'ready'])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('ready', $order->status);
        $this->assertSame($nearestDriver->id, $order->courier_id);
        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $order->id,
            'status' => 'ready',
            'user_id' => null,
        ]);

        $this->actingAs($nearestDriver)
            ->patch(route('driver.orders.status', $order), ['status' => 'delivering'])
            ->assertRedirect();

        $this->assertSame('delivering', $order->fresh()->status);
        $this->get(route('order.status', $order->reference))
            ->assertOk()
            ->assertJsonPath('status', 'delivering')
            ->assertJsonPath('label', Order::STATUSES['delivering']);
    }

    public function test_driver_presence_retries_unassigned_ready_orders(): void
    {
        $restaurant = Restaurant::create([
            'name' => 'Restaurant sans livreur initial',
            'slug' => 'restaurant-sans-livreur',
            'latitude' => 36.8065,
            'longitude' => 10.1815,
        ]);
        $driver = User::factory()->create([
            'role' => 'driver',
            'active' => true,
            'available' => true,
        ]);
        $order = $this->createDeliveryOrder($restaurant, 'ready');

        $this->actingAs($driver)
            ->postJson(route('driver.heartbeat'), [
                'available' => true,
                'latitude' => 36.8066,
                'longitude' => 10.1816,
            ])
            ->assertOk()
            ->assertJsonPath('orders.0.reference', $order->reference);

        $this->assertSame($driver->id, $order->fresh()->courier_id);
    }

    public function test_delivery_dispatch_requires_restaurant_coordinates_and_an_online_driver(): void
    {
        $restaurant = Restaurant::create([
            'name' => 'Restaurant sans coordonnées',
            'slug' => 'restaurant-sans-coordonnees',
        ]);
        $manager = User::factory()->create([
            'role' => 'restaurant',
            'restaurant_id' => $restaurant->id,
            'active' => true,
        ]);
        $order = $this->createDeliveryOrder($restaurant, 'preparing');

        $this->actingAs($manager)
            ->patch(route('restaurant.orders.status', $order), ['status' => 'ready'])
            ->assertRedirect();

        $this->assertNull($order->fresh()->courier_id);
        $this->get(route('order.status', $order->reference))
            ->assertOk()
            ->assertJsonPath('courier_assigned', false);
    }

    public function test_driver_has_a_separate_dashboard_and_cannot_open_platform_admin(): void
    {
        $driver = User::factory()->create([
            'role' => 'driver',
            'active' => true,
        ]);

        $this->actingAs($driver)
            ->get('/admin')
            ->assertRedirect(route('driver.dashboard'));

        $this->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('Mes livraisons');
    }

    public function test_restaurant_receives_only_its_own_new_order_notifications(): void
    {
        $restaurant = Restaurant::create([
            'name' => 'Restaurant propriétaire',
            'slug' => 'restaurant-proprietaire',
        ]);
        $otherRestaurant = Restaurant::create([
            'name' => 'Autre restaurant',
            'slug' => 'autre-restaurant',
        ]);
        $manager = User::factory()->create([
            'role' => 'restaurant',
            'restaurant_id' => $restaurant->id,
            'active' => true,
        ]);
        $ownOrder = $this->createDeliveryOrder($restaurant, 'received');
        $this->createDeliveryOrder($otherRestaurant, 'received');

        $this->actingAs($manager)
            ->getJson(route('restaurant.orders.new', ['after' => 0]))
            ->assertOk()
            ->assertJsonCount(1, 'orders')
            ->assertJsonPath('orders.0.reference', $ownOrder->reference);
    }

    public function test_admin_can_create_a_delivery_driver_account(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Livreur Test',
                'email' => 'livreur@example.test',
                'password' => 'Courier123',
                'password_confirmation' => 'Courier123',
                'role' => 'driver',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'livreur@example.test',
            'role' => 'driver',
            'available' => true,
        ]);
    }

    public function test_driver_logout_marks_the_driver_unavailable(): void
    {
        $driver = User::factory()->create([
            'role' => 'driver',
            'active' => true,
            'available' => true,
        ]);

        $this->actingAs($driver)
            ->post(route('driver.logout'))
            ->assertRedirect(route('driver.login'));

        $this->assertFalse((bool) $driver->fresh()->available);
    }

    public function test_database_seeder_runs_for_the_delivery_only_application(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'driver@delice-dor.tn',
            'role' => 'driver',
        ]);
        $this->assertSame('ready', Order::where('customer_name', 'Marie Leroy')->value('status'));
        $this->assertFalse(Schema::hasTable('reservations'));

        $orderCount = Order::count();
        $this->seed(DatabaseSeeder::class);
        $this->assertSame($orderCount, Order::count());
    }

    private function createDeliveryOrder(Restaurant $restaurant, string $status): Order
    {
        return Order::create([
            'reference' => Order::generateReference(),
            'restaurant_id' => $restaurant->id,
            'customer_name' => 'Client Test',
            'phone' => '20000000',
            'email' => null,
            'fulfillment_type' => 'delivery',
            'address' => 'Tunis, centre-ville',
            'subtotal' => 20,
            'delivery_fee' => 2,
            'total' => 22,
            'status' => $status,
        ]);
    }
}
