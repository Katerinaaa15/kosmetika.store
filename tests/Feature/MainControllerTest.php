<?php
namespace Tests\Feature;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
/**
 * Publiskā veikala kontroliera (MainController) testi: katalogs, filtri, kategorijas un preces lapa
 */
class MainControllerTest extends TestCase
{
    use RefreshDatabase;
    // Sākumlapa atgriež skatu "index" ar produktu sarakstu
    public function test_index_returns_index_view(): void
    {
        $response = $this->get(route('index'));
        $response->assertOk();
        $response->assertViewIs('index');
        $response->assertViewHas('products');
    }
    // Filtrs "Cena no": lētākas preces netiek rādītas
    public function test_index_returns_products_with_price_from_filter(): void
    {
        $category = Category::create([
            'name' => 'Test category',
            'code' => 'TEST-CATEGORY',
        ]);
        $productBelow = Product::create([
            'category_id' => $category->id,
            'code' => 'PRICE-001',
            'name' => 'Cheap product',
            'description' => 'Test product',
            'price' => 5.00,
            'image' => null,
        ]);
        $productAbove = Product::create([
            'category_id' => $category->id,
            'code' => 'PRICE-002',
            'name' => 'Expensive product',
            'description' => 'Test product',
            'price' => 15.00,
            'image' => null,
        ]);
        $response = $this->get(route('index', [
            'price_from' => 10,
        ]));
        $response->assertOk();
        $response->assertViewIs('index');
        $products = $response->viewData('products');
        $this->assertTrue($products->contains($productAbove));
        $this->assertFalse($products->contains($productBelow));
    }
    // Cenu diapazons: atlasa tikai preces starp "Cena no" un "līdz"
    public function test_index_returns_products_with_price_range_filter(): void
    {
        $category = Category::create([
            'name' => 'Test category',
            'code' => 'TEST-CATEGORY',
        ]);
        $productBelow = Product::create([
            'category_id' => $category->id,
            'code' => 'PRICE-005',
            'name' => 'Cheap product',
            'description' => 'Test product',
            'price' => 5.00,
            'image' => null,
        ]);
        $productInside = Product::create([
            'category_id' => $category->id,
            'code' => 'PRICE-006',
            'name' => 'Product in range',
            'description' => 'Test product',
            'price' => 10.00,
            'image' => null,
        ]);
        $productAbove = Product::create([
            'category_id' => $category->id,
            'code' => 'PRICE-007',
            'name' => 'Expensive product',
            'description' => 'Test product',
            'price' => 20.00,
            'image' => null,
        ]);
        $response = $this->get(route('index', [
            'price_from' => 8,
            'price_to' => 12,
        ]));
        $response->assertOk();
        $products = $response->viewData('products');
        $this->assertFalse($products->contains($productBelow));
        $this->assertTrue($products->contains($productInside));
        $this->assertFalse($products->contains($productAbove));
    }
    // Etiķetes filtrs "Populārs" (hit)
    public function test_index_filters_products_by_hit(): void
    {
        $category = Category::create([
            'name' => 'Test category',
            'code' => 'TEST-CATEGORY',
        ]);
        $hitProduct = Product::create([
            'category_id' => $category->id,
            'code' => 'HIT-001',
            'name' => 'Hit product',
            'description' => 'Test product',
            'price' => 10.00,
            'image' => null,
            'hit' => 1,
        ]);
        $regularProduct = Product::create([
            'category_id' => $category->id,
            'code' => 'HIT-002',
            'name' => 'Regular product',
            'description' => 'Test product',
            'price' => 10.00,
            'image' => null,
            'hit' => 0,
        ]);
        $response = $this->get(route('index', [
            'hit' => 1,
        ]));
        $response->assertOk();
        $products = $response->viewData('products');
        $this->assertTrue($products->contains($hitProduct));
        $this->assertFalse($products->contains($regularProduct));
    }
    // Etiķetes filtrs "Jaunums" (new)
    public function test_index_filters_products_by_new(): void
    {
        $category = Category::create([
            'name' => 'Test category',
            'code' => 'TEST-CATEGORY',
        ]);
        $newProduct = Product::create([
            'category_id' => $category->id,
            'code' => 'NEW-001',
            'name' => 'New product',
            'description' => 'Test product',
            'price' => 10.00,
            'image' => null,
            'new' => 1,
        ]);
        $oldProduct = Product::create([
            'category_id' => $category->id,
            'code' => 'NEW-002',
            'name' => 'Old product',
            'description' => 'Test product',
            'price' => 10.00,
            'image' => null,
            'new' => 0,
        ]);
        $response = $this->get(route('index', [
            'new' => 1,
        ]));
        $response->assertOk();
        $products = $response->viewData('products');
        $this->assertTrue($products->contains($newProduct));
        $this->assertFalse($products->contains($oldProduct));
    }
    // Etiķetes filtrs "Rekomendēts" (recommend)
    public function test_index_filters_products_by_recommend(): void
    {
        $category = Category::create([
            'name' => 'Test category',
            'code' => 'TEST-CATEGORY',
        ]);
        $recommendedProduct = Product::create([
            'category_id' => $category->id,
            'code' => 'REC-001',
            'name' => 'Recommended product',
            'description' => 'Test product',
            'price' => 10.00,
            'image' => null,
            'recommend' => 1,
        ]);
        $regularProduct = Product::create([
            'category_id' => $category->id,
            'code' => 'REC-002',
            'name' => 'Regular product',
            'description' => 'Test product',
            'price' => 10.00,
            'image' => null,
            'recommend' => 0,
        ]);
        $response = $this->get(route('index', [
            'recommend' => 1,
        ]));
        $response->assertOk();
        $products = $response->viewData('products');
        $this->assertTrue($products->contains($recommendedProduct));
        $this->assertFalse($products->contains($regularProduct));
    }
    // Validācija: "Cena no" nav skaitlis, lapa tiek attēlota ar kļūdu
    public function test_index_returns_validation_error_for_invalid_price_from(): void
    {
        $response = $this->get(route('index', [
            'price_from' => 'abc',
        ]));
        $response->assertOk();
        $response->assertViewIs('index');
        $errors = $response->viewData('errors');
        $this->assertTrue($errors->has('price_from'));
    }
    // Validācija: "Cena no" nedrīkst būt negatīva
    public function test_index_returns_validation_error_for_negative_price_from(): void
    {
        $response = $this->get(route('index', [
            'price_from' => -10,
        ]));
        $response->assertOk();
        $response->assertViewIs('index');
        $errors = $response->viewData('errors');
        $this->assertTrue($errors->has('price_from'));
    }
    // Validācija: "līdz" nav skaitlis
    public function test_index_returns_validation_error_for_invalid_price_to(): void
    {
        $response = $this->get(route('index', [
            'price_to' => 'abc',
        ]));
        $response->assertOk();
        $response->assertViewIs('index');
        $errors = $response->viewData('errors');
        $this->assertTrue($errors->has('price_to'));
    }
    // Validācija: "līdz" nedrīkst būt negatīva
    public function test_index_returns_validation_error_for_negative_price_to(): void
    {
        $response = $this->get(route('index', [
            'price_to' => -10,
        ]));
        $response->assertOk();
        $response->assertViewIs('index');
        $errors = $response->viewData('errors');
        $this->assertTrue($errors->has('price_to'));
    }
    // Validācija (gte): "līdz" nedrīkst būt mazāka par "Cena no"
    public function test_index_returns_validation_error_when_price_to_is_less_than_price_from(): void
    {
        $response = $this->get(route('index', [
            'price_from' => 20,
            'price_to' => 10,
        ]));
        $response->assertOk();
        $response->assertViewIs('index');
        $errors = $response->viewData('errors');
        $this->assertTrue($errors->has('price_to'));
    }
    // Kategoriju lapa atgriež visas kategorijas
    public function test_categories_returns_categories_view(): void
    {
        $category = Category::create([
            'name' => 'Test category',
            'code' => 'TEST-CATEGORY',
        ]);
        $response = $this->get(route('categories'));
        $response->assertOk();
        $response->assertViewIs('categories');
        $response->assertViewHas('categories');
        $categories = $response->viewData('categories');
        $this->assertTrue($categories->contains($category));
    }
    // Viena kategorija tiek atrasta pēc slug
    public function test_category_returns_category_view(): void
    {
        $category = Category::create([
            'name' => 'Test category',
            'code' => 'TEST-CATEGORY',
        ]);

        $response = $this->get(route('category', [
            'category' => $category->slug,
        ]));
        $response->assertOk();
        $response->assertViewIs('category');
        $response->assertViewHas('category', $category);
    }
    // Neesoša kategorija: atbilde 404
    public function test_category_returns_404_for_nonexistent_category(): void
    {
        $response = $this->get(route('category', [
            'category' => 'NONEXISTENT',
        ]));
        $response->assertNotFound();
    }
    // Preces lapa tiek atrasta pēc kategorijas un preces slug
    public function test_product_returns_product_view(): void
    {
        $category = Category::create([
            'name' => 'Test category',
            'code' => 'TEST-CATEGORY',
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'code' => 'CREAM-001',
            'name' => 'Face cream',
            'description' => 'Test product',
            'price' => 20.00,
            'image' => null,
        ]);
        $response = $this->get(route('product', [
            'category' => $category->slug,
            'product' => $product->slug,
        ]));
        $response->assertOk();
        $response->assertViewIs('product');
        $response->assertViewHas('category', $category);
        $response->assertViewHas('product', $product);
    }
    // Prece ar neesošu kategorijas slug: atbilde 404
    public function test_product_returns_404_for_nonexistent_category(): void
    {
        $category = Category::create([
            'name' => 'Test category',
            'code' => 'TEST-CATEGORY',
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'code' => 'CREAM-002',
            'name' => 'Face cream',
            'description' => 'Test product',
            'price' => 20.00,
            'image' => null,
        ]);
        $response = $this->get(route('product', [
            'category' => 'NONEXISTENT',
            'product' => $product->slug,
        ]));
        $response->assertNotFound();
    }
    // Esoša kategorija, bet neesoša prece: atbilde 404
    public function test_product_returns_404_for_nonexistent_product(): void
    {
        $category = Category::create([
            'name' => 'Test category',
            'code' => 'TEST-CATEGORY',
        ]);
        $response = $this->get(route('product', [
            'category' => $category->slug,
            'product' => 'NONEXISTENT',
        ]));
        $response->assertNotFound();
    }
}