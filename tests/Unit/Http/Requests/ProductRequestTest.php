<?php
namespace Tests\Unit\Http\Requests;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;
/**
 * ProductRequest validācijas noteikumu testi.
 */
class ProductRequestTest extends TestCase
{
    // Katra testa ieraksti tiek atcelti, lai tie neietekmētu citus testus
    use RefreshDatabase;

    // Pieprasījums ir atļauts (piekļuvi ierobežo starpprogrammatūra, nevis šī klase)
    public function test_request_is_authorized(): void
    {
        $request = new ProductRequest();

        $this->assertTrue($request->authorize());
    }

    // Derīgi preces dati ar esošu kategoriju iziet validāciju
    public function test_valid_product_data_passes_validation(): void
    {
        $category = Category::create([
            'code' => 'face-care',
            'name' => 'Face Care',
            'description' => 'Face care products',
        ]);

        $request = ProductRequest::create(
            '/admin/products',
            'POST'
        );

        $route = app('router')->getRoutes()->getByName('admin.products.store');

        $request->setRouteResolver(function () use ($route) {
            return $route;
        });

        $validator = Validator::make(
            [
                'code' => 'product-001',
                'name' => 'Test Product',
                'description' => 'Test product description',
                'price' => 15.50,
                'category_id' => $category->id,
                'count' => 10,
                'hit' => true,
                'new' => false,
                'recommend' => true,
            ],
            $request->rules()
        );

        $this->assertFalse($validator->fails());
    }

    // Nederīgi dati: īss kods un nosaukums, negatīva cena un daudzums, neesoša kategorija
    public function test_invalid_product_data_fails_validation(): void
    {
        $request = new ProductRequest();

        $validator = Validator::make(
            [
                'code' => 'ab',
                'name' => 'ab',
                'description' => 'test',
                'price' => -5,
                'category_id' => 999999,
                'count' => -1,
            ],
            $request->rules()
        );

        $this->assertTrue($validator->fails());

        $errors = $validator->errors()->toArray();

        $this->assertArrayHasKey('code', $errors);
        $this->assertArrayHasKey('name', $errors);
        $this->assertArrayHasKey('price', $errors);
        $this->assertArrayHasKey('category_id', $errors);
        $this->assertArrayHasKey('count', $errors);
    }

    // Izveidojot preci, kods nedrīkst atkārtoties (unikālums)
    public function test_duplicate_product_code_fails_on_store(): void
    {
        $category = Category::create([
            'code' => 'face-care',
            'name' => 'Face Care',
            'description' => 'Face care products',
        ]);

        Product::create([
            'code' => 'existing-product',
            'name' => 'Existing Product',
            'description' => 'Existing product description',
            'price' => 10,
            'category_id' => $category->id,
            'count' => 5,
        ]);

        $request = ProductRequest::create(
            '/admin/products',
            'POST'
        );

        $route = app('router')->getRoutes()->getByName('admin.products.store');

        $request->setRouteResolver(function () use ($route) {
            return $route;
        });

        $validator = Validator::make(
            [
                'code' => 'existing-product',
                'name' => 'New Product',
                'description' => 'New product description',
                'price' => 20,
                'category_id' => $category->id,
                'count' => 5,
            ],
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey(
            'code',
            $validator->errors()->toArray()
        );
    }
}
