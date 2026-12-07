<?php
namespace Tests\Feature\Person;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class OrderControllerTest extends TestCase
{
    use RefreshDatabase;
// Izveido lietotāju
    private function createUser(): User
    {
        /** @var User $user */
        $user = User::factory()->create();
        return $user;
    }
// Kategorijas izveidošana
    private function createCategory(): Category
    {
        return Category::create([
            'code' => 'face',
            'name' => 'Sejas kopšana',
            'description' => 'Produkti sejas kopšanai.',
        ]);
    }
// Produkta izveidošana
    private function createProduct(Category $category): Product
    {
        return Product::create([
            'category_id' => $category->id,
            'code' => 'retinol',
            'name' => 'Retinols',
            'description' => 'Retinola produkts sejas kopšanai.',
            'price' => 15.50,
            'hit' => 0,
            'new' => 0,
            'recommend' => 0,
            'count' => 10,
        ]);
    }
// Tests, kas pārbaudā, ka parasts reģistrēts lietotājs var pikļūt savu pasūtījumu vēstures skatam
    public function test_authenticated_user_can_view_orders_page(): void
    {
        $user = $this->createUser();
        Order::create([
            'status' => 1,
            'name' => 'Jānis Bērziņš',
            'phone' => '20000000',
            'email' => 'janis@example.com',
        ]);
        $response = $this->actingAs($user)
            ->get(route('person.orders.index'));
        $response->assertOk();
        $response->assertViewIs('auth.orders.index');
        $response->assertViewHas('orders');
    }
// Tests, kas pārbaudā, ka viesis nevar pikļūt pasūtījumu vēstures skatam
    public function test_guest_cannot_view_orders_page(): void
    {
        $response = $this->get(route('person.orders.index'));
        $response->assertRedirect(route('login'));
    }
// Tests, kas pārbaudā, ka viesis nevar pikļūt agrāk noformētām pasūtījumam
    public function test_guest_cannot_view_order(): void
    {
        $order = Order::create([
            'status' => 1,
            'name' => 'Jānis Bērziņš',
            'phone' => '20000000',
            'email' => 'janis@example.com',
        ]);
        $response = $this->get(
            route('person.orders.show', $order)
        );
        $response->assertRedirect(route('login'));
    }
// Tests, kas pārbaudā, ka bloķēts lietotājs nevar pikļūt pasūtījumu vēsturs skatam
    public function test_banned_user_cannot_view_orders_page(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'banned_at' => now(),
        ]);
        $response = $this->actingAs($user)
            ->get(route('person.orders.index'));
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
    }
// Tests, kas pārbaudā, ka pasūtījums satur produktus
    public function test_order_can_have_products(): void
    {
        $user = $this->createUser();
        $category = $this->createCategory();
        $product = $this->createProduct($category);
        $order = Order::create([
            'status' => 1,
            'name' => 'Jānis Bērziņš',
            'phone' => '20000000',
            'email' => 'janis@example.com',
            'user_id' => $user->id,
        ]);
        $order->products()->attach($product->id, [
            'count' => 2,
        ]);
        $order->load('products');
        $this->assertCount(1, $order->products);
        $this->assertEquals(
            2,
            $order->products->first()->pivot->count
        );
    }
}
