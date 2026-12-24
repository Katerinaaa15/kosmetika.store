<?php
namespace Tests\Feature;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
/**
 * Lietotāja pasūtījumu kontroliera testi: saraksts, atsevišķa pasūtījuma apskate un piekļuves kontrole.
 * Statuss 1 = noformēts pasūtījums, 0 = grozs.
 */
class OrderControllerTest extends TestCase
{
    use RefreshDatabase;
    // Palīgfunkcija: izveido pasūtījumu norādītajam lietotājam ar vēlamo statusu
    private function createOrder(User $user, int $status = 1, string $name = 'Test Order'): Order
    {
        $order = new Order();
        $order->status = $status;
        $order->name = $name;
        $order->phone = '20000000';
        $order->user_id = $user->id;
        $order->save();
        return $order;
    }
    // Autorizēts lietotājs redz pasūtījumu saraksta skatu
    public function test_index_returns_orders_view_for_authenticated_user(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($user);
        $response = $this->get(route('person.orders.index'));
        $response->assertOk();
        $response->assertViewIs('auth.orders.index');
        $response->assertViewHas('orders');
    }
    // Lietotājs redz tikai savus pasūtījumus, nevis citu lietotāju
    public function test_index_returns_only_authenticated_users_orders(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $otherUser = User::create([
            'name' => 'Other User',
            'email' => 'other@example.com',
            'password' => 'password',
        ]);
        $userOrder = $this->createOrder($user, 1, 'User Order');
        $otherUserOrder = $this->createOrder($otherUser, 1, 'Other User Order');
        $this->actingAs($user);
        $response = $this->get(route('person.orders.index'));
        $response->assertOk();
        $orders = $response->viewData('orders');
        $this->assertTrue($orders->contains($userOrder));
        $this->assertFalse($orders->contains($otherUserOrder));
    }
    // Nenoformēti pasūtījumi (grozs, statuss 0) sarakstā netiek rādīti
    public function test_index_does_not_return_unconfirmed_orders_for_regular_user(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => 'password',
        ]);
        $confirmedOrder = $this->createOrder($user, 1, 'Confirmed Order');
        $unconfirmedOrder = $this->createOrder($user, 0, 'Unconfirmed Order');
        $this->actingAs($user);
        $response = $this->get(route('person.orders.index'));
        $response->assertOk();
        $orders = $response->viewData('orders');
        $this->assertTrue($orders->contains($confirmedOrder));
        $this->assertFalse($orders->contains($unconfirmedOrder));
    }
    // Administrators redz visu lietotāju noformētos pasūtījumus
    public function test_index_returns_all_confirmed_orders_for_admin(): void
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $admin->is_admin = 1;
        $admin->save();
        $user = User::create([
            'name' => 'Regular User',
            'email' => 'user@example.com',
            'password' => 'password',
        ]);
        $adminOrder = $this->createOrder($admin, 1, 'Admin Order');
        $userOrder = $this->createOrder($user, 1, 'User Order');
        $this->actingAs($admin);
        $response = $this->get(route('person.orders.index'));
        $response->assertOk();
        $orders = $response->viewData('orders');
        $this->assertTrue($orders->contains($adminOrder));
        $this->assertTrue($orders->contains($userOrder));
    }
    // Arī administratoram nenoformēti pasūtījumi netiek rādīti
    public function test_index_does_not_return_unconfirmed_orders_for_admin(): void
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $admin->is_admin = 1;
        $admin->save();
        $confirmedOrder = $this->createOrder($admin, 1, 'Confirmed Order');
        $unconfirmedOrder = $this->createOrder($admin, 0, 'Unconfirmed Order');
        $this->actingAs($admin);
        $response = $this->get(route('person.orders.index'));
        $response->assertOk();
        $orders = $response->viewData('orders');
        $this->assertTrue($orders->contains($confirmedOrder));
        $this->assertFalse($orders->contains($unconfirmedOrder));
    }
    // Jaunākie pasūtījumi tiek rādīti pirmie (kārtošana pēc created_at dilstoši)
    public function test_index_orders_results_by_created_at_descending(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => 'password',
        ]);
        $oldOrder = $this->createOrder($user, 1, 'Old Order');
        $oldOrder->created_at = now()->subDays(2);
        $oldOrder->save();
        $newOrder = $this->createOrder($user, 1, 'New Order');
        $this->actingAs($user);
        $response = $this->get(route('person.orders.index'));
        $response->assertOk();
        $orders = $response->viewData('orders');
        $this->assertSame($newOrder->id, $orders->first()->id);
        $this->assertSame($oldOrder->id, $orders->last()->id);
    }

    // Lapošana: 10 pasūtījumi lapā, 11. pasūtījums pāriet uz nākamo lapu
    public function test_index_paginates_orders_by_ten(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        for ($i = 1; $i <= 11; $i++) {
            $this->createOrder($user, 1, 'Order ' . $i);
        }

        $this->actingAs($user);
        $response = $this->get(route('person.orders.index'));
        $response->assertOk();
        $orders = $response->viewData('orders');
        $this->assertSame(10, $orders->perPage());
        $this->assertSame(11, $orders->total());
        $this->assertSame(1, $orders->currentPage());
        $this->assertTrue($orders->hasMorePages());
    }
    // Pasūtījuma īpašnieks var atvērt sava pasūtījuma detaļas
    public function test_show_returns_order_view_for_order_owner(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $order = $this->createOrder($user);
        $this->actingAs($user);
        $response = $this->get(route('person.orders.show', $order));
        $response->assertOk();
        $response->assertViewIs('auth.orders.show');
        $response->assertViewHas('order', $order);
    }
    // Administrators var atvērt cita lietotāja pasūtījumu
    public function test_show_allows_admin_to_view_another_users_order(): void
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $admin->is_admin = 1;
        $admin->save();
        $user = User::create([
            'name' => 'Regular User',
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $order = $this->createOrder($user, 1, 'User Order');
        $this->actingAs($admin);
        $response = $this->get(route('person.orders.show', $order));
        $response->assertOk();
        $response->assertViewIs('auth.orders.show');
        $response->assertViewHas('order', $order);
    }
    // Neesošs pasūtījums: atbilde 404
    public function test_show_returns_404_for_nonexistent_order(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($user);
        $response = $this->get(route('person.orders.show', 999999));
        $response->assertNotFound();
    }
    // Viesis tiek pārvirzīts (nav piekļuves pasūtījumu sarakstam)
    public function test_index_requires_authentication(): void
    {
        $response = $this->get(route('person.orders.index'));
        $response->assertRedirect();
    }
    // Viesis tiek pārvirzīts (nav piekļuves pasūtījuma detaļām)
    public function test_show_requires_authentication(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => 'password',
        ]);
        $order = $this->createOrder($user);
        $response = $this->get(route('person.orders.show', $order));
        $response->assertRedirect();
    }
    // Palīgfunkcija: izveido produktu, groza pasūtījumu ar to un apstiprina pasūtījumu (saglabā cenas kopiju)
    private function createPlacedOrderWithProduct(User $user, float $price, int $count): array
    {
        $category = Category::create(['code' => 'kat-' . uniqid(), 'name' => 'Testa kategorija']);
        $product = Product::create([
            'category_id' => $category->id,
            'code' => 'prod-' . uniqid(),
            'name' => 'Testa produkts',
            'description' => 'Apraksts',
            'price' => $price,
            'count' => 10,
        ]);
        $order = Order::create(['user_id' => $user->id]);
        $order->products()->attach($product->id, ['count' => $count]);
        $order->saveOrder('Test', '20000000', $user->email);
        return [$order->fresh(), $product];
    }
    // Pēc apstiprināšanas pasūtījumā tiek saglabāts produkta nosaukums un cena
    public function test_placing_order_saves_product_name_and_price(): void
    {
        $user = User::create(['name' => 'Test User', 'email' => 'user@example.com', 'password' => 'password']);
        [$order, $product] = $this->createPlacedOrderWithProduct($user, 10, 2);
        $item = $order->items->first();
        $this->assertSame('Testa produkts', $item->product_name);
        $this->assertEquals(10, $item->product_price);
        $this->assertEquals(22, $order->getFullPrice()); // 2 x 10 + 2 piegāde
    }
    // Produkta cenas maiņa neietekmē jau veikta pasūtījuma cenas un summu
    public function test_product_price_change_does_not_change_placed_order(): void
    {
        $user = User::create(['name' => 'Test User', 'email' => 'user@example.com', 'password' => 'password']);
        [$order, $product] = $this->createPlacedOrderWithProduct($user, 10, 2);
        $product->update(['price' => 50]);
        $this->actingAs($user);
        $response = $this->get(route('person.orders.show', $order));
        $response->assertOk();
        $response->assertSee('10 EUR');
        $response->assertSee('22 EUR');
        $response->assertDontSee('50 EUR');
        $this->assertEquals(22, $order->fresh()->getFullPrice());
    }
    // Izdzēsts produkts pasūtījumā paliek ar nosaukumu un summā tiek ieskaitīts
    public function test_deleted_product_stays_in_placed_order(): void
    {
        $user = User::create(['name' => 'Test User', 'email' => 'user@example.com', 'password' => 'password']);
        [$order, $product] = $this->createPlacedOrderWithProduct($user, 10, 2);
        $product->delete();
        $this->actingAs($user);
        $response = $this->get(route('person.orders.show', $order));
        $response->assertOk();
        $response->assertSee('Testa produkts');
        $response->assertSee('22 EUR');
        $this->assertEquals(22, $order->fresh()->getFullPrice());
    }
}
