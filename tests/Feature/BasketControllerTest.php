<?php
namespace Tests\Feature;
use App\Http\Middleware\BasketIsNotEmpty;
use App\Mail\OrderConfirmed;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OmnivaParcelLockerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;
class BasketControllerTest extends TestCase
{
    use RefreshDatabase;

    // Helperi
    private function createCategory(): Category
    {
        return Category::create([
            'code' => 'kategorija-' . uniqid(),
            'name' => 'Testa kategorija',
        ]);
    }

    private function createProduct(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'category_id' => $this->createCategory()->id,
            'code' => 'produkts-' . uniqid(),
            'name' => 'Testa produkts',
            'description' => 'Apraksts',
            'price' => 10,
            'count' => 10,
            'hit' => 0,
            'new' => 0,
            'recommend' => 0,
        ], $attributes));
    }

    private function createOrderWithProduct(Product $product, int $count = 1): Order
    {
        $order = Order::create();
        $order->products()->attach($product->id, ['count' => $count]);
        return $order;
    }

// Tests, kas pārbaudā, ka grozs satur pasūtījumu (order ID) no sessijas
    public function test_basket_page_shows_order_from_session(): void
    {
        $product = $this->createProduct();
        $order = $this->createOrderWithProduct($product, 2);
        $response = $this->withSession(['orderId' => $order->id])
            ->get(route('basket'));
        $response->assertOk();
        $response->assertViewIs('basket');
        $response->assertViewHas('order', function ($viewOrder) use ($order) {
            return $viewOrder->id === $order->id;
        });
    }
// Tests, kas pārbaudā, ka grozā nav pasūtījumu, kad sessija nesatur (order ID)
    public function test_basket_page_shows_no_order_when_session_has_no_order_id(): void
    {
// basket() nekad nepāradresē (tikai basket() metode pati, bez
// vidusprogrammatūras loģikas), taču maršrutu sargā basket_not_empty,
// tāpēc, lai testētu tieši basket() kodu, jāatslēdz middleware.
        $response = $this->withoutMiddleware(BasketIsNotEmpty::class)
            ->get(route('basket'));
        $response->assertOk();
        $response->assertViewIs('basket');
        $response->assertViewHas('order', null);
    }

// basketAdd(), atgriež 404, ja produkts neeksistē
    public function test_basket_add_returns_404_for_nonexistent_product(): void
    {
        $response = $this->post(route('basket-add', 999999));
        $response->assertNotFound();
    }
// basketAdd() pievieno produktu esošajam pasūtījumam
    public function test_basket_add_attaches_product_to_existing_order(): void
    {
        $order = Order::create();
        $product = $this->createProduct();
        $response = $this->withSession(['orderId' => $order->id])
            ->post(route('basket-add', $product->id));
        $order->refresh();
        $this->assertTrue($order->products->contains($product->id));
        $this->assertEquals(1, $order->products->first()->pivot->count);
        $response->assertRedirect(route('basket'));
    }
// basketAdd() palielina produktu daudzumu pasūtījumā
    public function test_basket_add_increments_count_for_product_already_in_order(): void
    {
        $product = $this->createProduct();
        $order = $this->createOrderWithProduct($product, 1);
        $response = $this->withSession(['orderId' => $order->id])
            ->post(route('basket-add', $product->id));
        $order->refresh();
        $this->assertEquals(2, $order->products()->where('product_id', $product->id)->first()->pivot->count);
        $response->assertRedirect(route('basket'));
    }
// basketAdd() uzstādā user ID, kad lietotājs ir autentificēts
    public function test_basket_add_sets_user_id_when_authenticated(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();
        $this->actingAs($user)
            ->post(route('basket-add', $product->id));
        $orderId = session('orderId');
        $order = Order::find($orderId);
        $this->assertEquals($user->id, $order->user_id);
    }
//  basketAdd() pārvirzā uz produkta lapu, ja produkta daudzuma pārsniedz pieejamo
    public function test_basket_add_redirects_to_product_page_with_error_when_requested_count_exceeds_available(): void
    {
// Pieejamais daudzums (1) tiek ņemts no datubāzes
        $product = $this->createProduct(['count' => 1]);
        $order = $this->createOrderWithProduct($product, 1);
        $response = $this->withSession(['orderId' => $order->id])
            ->post(route('basket-add', $product->id));
        $response->assertRedirect(route('product', [
            $product->category->slug,
            $product->slug,
        ]));
        $response->assertSessionHasErrors('quantity');
    }
// basketAdd() ignorē no pieprasījuma nosūtīto available_count (tiek lietots products.count no datubāzes)
    public function test_basket_add_ignores_available_count_from_request(): void
    {
        $product = $this->createProduct(['count' => 1]);
        $order = $this->createOrderWithProduct($product, 1);
        $response = $this->withSession(['orderId' => $order->id])
            ->post(route('basket-add', $product->id), ['available_count' => 999]);
        $response->assertSessionHasErrors('quantity');
        $this->assertEquals(1, $order->products()->where('product_id', $product->id)->first()->pivot->count);
    }
     // basketRemove()
    public function test_basket_remove_redirects_to_basket_when_no_order_in_session(): void
    {
        $product = $this->createProduct();
        $response = $this->withoutMiddleware(BasketIsNotEmpty::class)
            ->post(route('basket-remove', $product->id));
        $response->assertRedirect(route('basket'));
    }

    public function test_basket_remove_detaches_product_when_count_is_one(): void
    {
        $product = $this->createProduct();
        $order = $this->createOrderWithProduct($product, 1);
        $this->withSession(['orderId' => $order->id])
            ->post(route('basket-remove', $product->id));
        $order->refresh();
        $this->assertFalse($order->products->contains($product->id));
    }

    // basketPlace()
    public function test_basket_place_redirects_to_index_when_no_order_in_session(): void
    {
        $response = $this->withoutMiddleware(BasketIsNotEmpty::class)
            ->get(route('basket-place'));
        $response->assertRedirect(route('index'));
    }

    public function test_basket_place_shows_order_view(): void
    {
        $product = $this->createProduct();
        $order = $this->createOrderWithProduct($product, 1);
        $response = $this->withSession(['orderId' => $order->id])
            ->get(route('basket-place'));
        $response->assertOk();
        $response->assertViewIs('order');
        $response->assertViewHas('order', function ($viewOrder) use ($order) {
            return $viewOrder->id === $order->id;
        });
    }

    // basketConfirm()
    private function fakeOmniva(): void
    {
        Http::fake([
            OmnivaParcelLockerService::OMNIVA_JSON_URL => Http::response(ParcelLockerControllerTest::omnivaLocations()),
        ]);
    }

    private function parcelLocker(): array
    {
        return [
            'parcel_locker_city' => 'Rīga',
            'parcel_locker_name' => 'Rīgas Akropoles pakomāts',
        ];
    }

    public function test_basket_confirm_redirects_to_index_when_no_order_in_session(): void
    {
        $this->fakeOmniva();
        $response = $this->withoutMiddleware(BasketIsNotEmpty::class)
            ->post(route('basket-confirm'), [
                'name' => 'Jānis',
                'phone' => '20000000',
                'email' => 'janis@example.com',
            ] + $this->parcelLocker());
        $response->assertRedirect(route('index'));
    }

    public function test_basket_confirm_does_not_fail_when_confirmation_email_cannot_be_sent(): void
    {
        $this->fakeOmniva();
        Mail::shouldReceive('to')
            ->once()
            ->andThrow(new \RuntimeException('SMTP 556 nullMX'));
        $product = $this->createProduct(['count' => 10]);
        $order = $this->createOrderWithProduct($product, 2);
        $response = $this->withSession(['orderId' => $order->id])
            ->post(route('basket-confirm'), [
                'name' => 'Jānis',
                'phone' => '20000000',
                'email' => 'janis@example.com',
            ] + $this->parcelLocker());
        $response->assertRedirect(route('index'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('warning');
        $this->assertEquals(1, $order->fresh()->status);
        $this->assertEquals(8, $product->fresh()->count);
    }

    public function test_basket_confirm_does_not_require_email_for_authenticated_user(): void
    {
        Mail::fake();
        $this->fakeOmniva();
        $user = User::factory()->create();
        $product = $this->createProduct(['count' => 10]);
        $order = $this->createOrderWithProduct($product, 2);
        $response = $this->actingAs($user)
            ->withSession(['orderId' => $order->id])
            ->post(route('basket-confirm'), [
                'name' => 'Jānis',
                'phone' => '20000000',
            ] + $this->parcelLocker());
        $response->assertSessionDoesntHaveErrors('email');
        $response->assertRedirect(route('index'));
        $order->refresh();
        $this->assertEquals($user->email, $order->email);
    }

    public function test_basket_confirm_requires_parcel_locker(): void
    {
        $this->fakeOmniva();
        $product = $this->createProduct();
        $order = $this->createOrderWithProduct($product);
        $response = $this->withSession(['orderId' => $order->id])
            ->post(route('basket-confirm'), [
                'name' => 'Jānis',
                'phone' => '20000000',
                'email' => 'janis@example.com',
            ]);
        $response->assertSessionHasErrors(['parcel_locker_city', 'parcel_locker_name']);
        $this->assertEquals(0, $order->fresh()->status);
    }

    public function test_basket_confirm_rejects_locker_from_another_city(): void
    {
        $this->fakeOmniva();
        $product = $this->createProduct();
        $order = $this->createOrderWithProduct($product);
        $response = $this->withSession(['orderId' => $order->id])
            ->post(route('basket-confirm'), [
                'name' => 'Jānis',
                'phone' => '20000000',
                'email' => 'janis@example.com',
                'parcel_locker_city' => 'Ogre',
                'parcel_locker_name' => 'Rīgas Akropoles pakomāts',
            ]);
        $response->assertSessionHasErrors('parcel_locker_name');
        $this->assertEquals(0, $order->fresh()->status);
        $this->assertNull($order->fresh()->parcel_locker_name);
    }

    public function test_basket_confirm_rejects_non_latvian_locker(): void
    {
        $this->fakeOmniva();
        $product = $this->createProduct();
        $order = $this->createOrderWithProduct($product);
        $response = $this->withSession(['orderId' => $order->id])
            ->post(route('basket-confirm'), [
                'name' => 'Jānis',
                'phone' => '20000000',
                'email' => 'janis@example.com',
                'parcel_locker_city' => 'Tallinn',
                'parcel_locker_name' => 'Tallinna pakiautomaat',
            ]);
        $response->assertSessionHasErrors('parcel_locker_name');
    }
}
