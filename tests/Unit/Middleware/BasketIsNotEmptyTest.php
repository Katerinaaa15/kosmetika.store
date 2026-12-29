<?php
namespace Tests\Unit\Middleware;
use App\Http\Middleware\BasketIsNotEmpty;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tests\TestCase;
/**
 * Starpprogrammatūras BasketIsNotEmpty testi: groza darbības ir pieejamas tikai ar netukšu grozu.
 * Grozs tiek glabāts kā pasūtījums, kura ID ir sesijā (orderId).
 */
class BasketIsNotEmptyTest extends TestCase
{
    use RefreshDatabase;

    // Sesijā nav groza: pārvirzīšana uz sākumlapu ar brīdinājumu
    public function test_redirects_to_index_when_order_id_is_not_in_session(): void
    {
        $request = Request::create('/basket', 'GET');
        $middleware = new BasketIsNotEmpty();
        $next = function (Request $request) {
            return new Response('next');
        };
        $response = $middleware->handle($request, $next);
        $this->assertTrue($response->isRedirect(route('index')));
        $this->assertSame('Jūsu grozs ir tukšs!', session('warning'));
    }
    // Sesijas pasūtījums datubāzē neeksistē: tiek izmests ModelNotFoundException (atbilde 404)
    public function test_returns_404_when_order_from_session_does_not_exist(): void
    {
        session(['orderId' => 999999]);
        $request = Request::create('/basket', 'GET');
        $middleware = new BasketIsNotEmpty();
        $next = function (Request $request) {
            return new Response('next');
        };
        $this->withoutExceptionHandling();
        $this->expectException(
            \Illuminate\Database\Eloquent\ModelNotFoundException::class
        );
        $middleware->handle($request, $next);
    }
    // Pasūtījums eksistē, bet bez preces: grozs uzskatāms par tukšu
    public function test_redirects_to_index_when_order_has_no_products(): void
    {
        $order = new Order();
        $order->status = 0;
        $order->save();
        session(['orderId' => $order->id]);
        $request = Request::create('/basket', 'GET');
        $middleware = new BasketIsNotEmpty();
        $next = function (Request $request) {
            return new Response('next');
        };
        $response = $middleware->handle($request, $next);
        $this->assertTrue($response->isRedirect(route('index')));
        $this->assertSame('Jūsu grozs ir tukšs!', session('warning'));
    }
    // Grozā ir vismaz viena prece: pieprasījums tiek nodots tālāk
    public function test_passes_request_to_next_when_order_contains_products(): void
    {
        $order = new Order();
        $order->status = 0;
        $order->save();
// Produktam jāpieder esošai kategorijai (foreign key)
        $category = Category::create(['code' => 'test', 'name' => 'Test Category']);
        $product = new Product();
        $product->category_id = $category->id;
        $product->code = 'TEST001';
        $product->name = 'Test Product';
        $product->description = 'Test description';
        $product->image = null;
        $product->price = 10.00;
        $product->new = 0;
        $product->hit = 0;
        $product->recommend = 0;
        $product->count = 10;
        $product->save();
        $order->products()->attach($product->id, [
            'count' => 1,
        ]);
        session(['orderId' => $order->id]);
        $request = Request::create('/basket', 'GET');
        $middleware = new BasketIsNotEmpty();
        $next = function (Request $request) {
            return new Response('next');
        };
        $response = $middleware->handle($request, $next);
        $this->assertSame('next', $response->getContent());
        $this->assertSame(200, $response->getStatusCode());
    }
}