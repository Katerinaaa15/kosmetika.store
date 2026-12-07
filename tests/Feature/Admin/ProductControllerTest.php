<?php
namespace Tests\Feature\Admin;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
class ProductControllerTest extends TestCase
{
    use RefreshDatabase;
// Administratotra izveidošana
    private function createAdmin(): User
    {
        /** @var User $admin */
        $admin = User::factory()->create();
        $admin->is_admin = 1;
        $admin->save();
        return $admin;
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
// Tests, kas pārbaudā, ka administrators var piekļūt produktu pārvaldības skatam
    public function test_admin_can_view_product_index(): void
    {
        $admin = $this->createAdmin();
        $category = $this->createCategory();
        $this->createProduct($category);
        $response = $this->actingAs($admin)
            ->get(route('admin.products.index'));
        $response->assertOk();
        $response->assertViewIs('auth.products.index');
        $response->assertViewHas('products');
    }
// Tests, kas pārbaudā, ka administrators var apskatīt produkta izveidošanas skatu
    public function test_admin_can_view_create_product_form(): void
    {
        $admin = $this->createAdmin();
        $response = $this->actingAs($admin)
            ->get(route('admin.products.create'));
        $response->assertOk();
        $response->assertViewIs('auth.products.form');
    }
// Tests, kas pārbaudā, ka administrators var izveidot jaunu produktu un tās saglabāsies datubāzē
    public function test_admin_can_create_product(): void
    {
        $admin = $this->createAdmin();
        $category = $this->createCategory();
        $response = $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'code' => 'vitamin-c',
                'name' => 'Vitamin C',
                'description' => 'Vitamin C produkts sejai.',
                'price' => 12.50,
                'category_id' => $category->id,
                'count' => 20,
            ]);
        $response->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseHas('products', [
            'code' => 'vitamin-c',
            'name' => 'Vitamin C',
            'price' => 12.50,
            'category_id' => $category->id,
            'count' => 20,
            'hit' => 0,
            'new' => 0,
            'recommend' => 0,
        ]);
    }
// Tests, kas pārbaudā, ka administrators var izveidot produktu ar attēlu
    public function test_admin_can_create_product_with_image(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $category = $this->createCategory();
        $image = UploadedFile::fake()->image('product.jpg');
        $response = $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'code' => 'serum',
                'name' => 'Sejas serums',
                'description' => 'Sejas serums ikdienas kopšanai.',
                'price' => 20,
                'category_id' => $category->id,
                'count' => 5,
                'image' => $image,
            ]);
        $response->assertRedirect(route('admin.products.index'));
        $product = Product::where('code', 'serum')->first();
        $this->assertNotNull($product);
        $this->assertNotNull($product->image);
        Storage::disk('public')->assertExists($product->image);
    }
// Tests, kas pārbaudā, neatzīmētās etiķetes tiek saglabātās kā '0'
    public function test_unchecked_product_flags_are_saved_as_zero(): void
    {
        $admin = $this->createAdmin();
        $category = $this->createCategory();
        $response = $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'code' => 'cleanser',
                'name' => 'Sejas tīrītājs',
                'description' => 'Sejas tīrīšanas līdzeklis.',
                'price' => 10,
                'category_id' => $category->id,
                'count' => 10,
            ]);
        $response->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseHas('products', [
            'code' => 'cleanser',
            'hit' => 0,
            'new' => 0,
            'recommend' => 0,
        ]);
    }
// Tests, kas pārbaudā, atzīmētās etiķetes tiek saglabātās kā '1'
    public function test_selected_product_flags_are_saved_as_one(): void
    {
        $admin = $this->createAdmin();
        $category = $this->createCategory();
        $response = $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'code' => 'popular-product',
                'name' => 'Populārs produkts',
                'description' => 'Populārs produkts testēšanai.',
                'price' => 25,
                'category_id' => $category->id,
                'count' => 10,
                'hit' => 1,
                'new' => 1,
                'recommend' => 1,
            ]);
        $response->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseHas('products', [
            'code' => 'popular-product',
            'hit' => 1,
            'new' => 1,
            'recommend' => 1,
        ]);
    }
// Tests, kas pārbaudā, ka administrators var apskatīt izvēlēto produktu
    public function test_admin_can_view_product(): void
    {
        $admin = $this->createAdmin();
        $category = $this->createCategory();
        $product = $this->createProduct($category);
        $response = $this->actingAs($admin)
            ->get(route('admin.products.show', $product));
        $response->assertOk();
        $response->assertViewIs('auth.products.show');
        $response->assertViewHas('product', $product);
    }
// Tests, kas pārbaudā, ka administrators var apskatīt produkta rediģēšanas skatu
    public function test_admin_can_view_edit_product_form(): void
    {
        $admin = $this->createAdmin();
        $category = $this->createCategory();
        $product = $this->createProduct($category);
        $response = $this->actingAs($admin)
            ->get(route('admin.products.edit', $product));
        $response->assertOk();
        $response->assertViewIs('auth.products.form');
        $response->assertViewHas('product', $product);
    }
// Tests, kas pārbaudā, ka administrators var atjaunot produktu
    public function test_admin_can_update_product(): void
    {
        $admin = $this->createAdmin();
        $category = $this->createCategory();
        $product = $this->createProduct($category);
        $response = $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'code' => 'retinol-updated',
                'name' => 'Atjaunots retinols',
                'description' => 'Atjaunots retinola produkts.',
                'price' => 18.50,
                'category_id' => $category->id,
                'count' => 25,
            ]);
        $response->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'code' => 'retinol-updated',
            'name' => 'Atjaunots retinols',
            'price' => 18.50,
            'count' => 25,
        ]);
    }
// Tests, kas pārbaudā, ka administrators var atjaunot produktu ar attēlu
    public function test_admin_can_update_product_with_new_image(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $category = $this->createCategory();
        $product = $this->createProduct($category);
        $oldImage = UploadedFile::fake()->image('old.jpg');
        $oldImagePath = $oldImage->store('products', 'public');
        $product->image = $oldImagePath;
        $product->save();
        Storage::disk('public')->assertExists($oldImagePath);
        $newImage = UploadedFile::fake()->image('new.jpg');
        $response = $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'code' => $product->code,
                'name' => $product->name,
                'description' => $product->description,
                'price' => $product->price,
                'category_id' => $category->id,
                'count' => $product->count,
                'image' => $newImage,
            ]);
        $response->assertRedirect(route('admin.products.index'));
        $product->refresh();
        $this->assertNotNull($product->image);
        Storage::disk('public')->assertExists($product->image);
        Storage::disk('public')->assertMissing($oldImagePath);
    }
// Tests, kas pārbaudā, ka administrators var dzēst produktu
    public function test_admin_can_delete_product(): void
    {
        $admin = $this->createAdmin();
        $category = $this->createCategory();
        $product = $this->createProduct($category);
        $response = $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product));

        $response->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseMissing('products', [
            'id' => $product->id,
        ]);
    }
// Tests, kas pārbaudā, ka parasts reģistrēts lietotājs nevar pikļūt administratora produktu pārvaldības skatiem
    public function test_regular_user_cannot_access_product_admin_pages(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $response = $this->actingAs($user)
            ->get(route('admin.products.index'));
        $response->assertRedirect(route('index'));
    }
// Tests, kas pārbaudā, ka bloķēts lietotājs nevar pikļūt administratora produktu pārvaldības skatiem
    public function test_banned_user_cannot_access_product_admin_pages(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'banned_at' => now(),
        ]);
        $response = $this->actingAs($user)
            ->get(route('admin.products.index'));
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
    }
// Tests, kas pārbaudā, ka viesis nevar pikļūt administratora produktu pārvaldības skatiem
    public function test_guest_cannot_access_product_admin_pages(): void
    {
        $response = $this->get(route('admin.products.index'));
        $response->assertRedirect(route('login'));
    }
}