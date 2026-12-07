<?php
namespace Tests\Feature\Admin;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
class CategoryControllerTest extends TestCase
{
    use RefreshDatabase;
// Lietotāja izveidošana ar administratora tiesībām
    private function createAdmin(): User
    {
        /** @var User $admin */
        $admin = User::factory()->create();
        $admin->is_admin = 1;
        $admin->save();
        return $admin;
    }
// Tests, kas pārbaudā, ka administrators var nokļūt kategoriju pārvaldības skatā
    public function test_admin_can_view_category_index(): void
    {
        $admin = $this->createAdmin();
        Category::create([
            'code' => 'face',
            'name' => 'Sejas kopšana',
            'description' => 'Produkti sejas kopšanai.',
        ]);
        $response = $this->actingAs($admin)
            ->get(route('admin.categories.index'));
        $response->assertOk();
        $response->assertViewIs('auth.categories.index');
        $response->assertViewHas('categories');
    }
// Tests, kas pārbaudā, ka administrators var nokļūt kategoriju izveidošanas skatā
    public function test_admin_can_view_create_category_form(): void
    {
        $admin = $this->createAdmin();
        $response = $this->actingAs($admin)
            ->get(route('admin.categories.create'));

        $response->assertOk();
        $response->assertViewIs('auth.categories.form');
    }
// Tests, kas pārbaudā, ka administrators var izveidot jaunu kategoriju bez attēla, saglabāt to datubāzē
    public function test_admin_can_create_category_without_image(): void
    {
        $admin = $this->createAdmin();
         $response = $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'code' => 'hair',
                'name' => 'Matu kopšana',
                'description' => 'Produkti matu kopšanai.',
            ]);
        $response->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('categories', [
            'code' => 'hair',
            'name' => 'Matu kopšana',
            'description' => 'Produkti matu kopšanai.',
        ]);
    }
// Tests, kas pārbaudā, ka administrators var izveidot jaunu kategoriju ar attēlu
    public function test_admin_can_create_category_with_image(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $image = UploadedFile::fake()->image('category.jpg');
        $response = $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'code' => 'body',
                'name' => 'Ķermeņa kopšana',
                'description' => 'Produkti ķermeņa kopšanai.',
                'image' => $image,
            ]);
        $response->assertRedirect(route('admin.categories.index'));
        $category = Category::firstWhere('code', 'body');
        $this->assertNotNull($category);
        $this->assertNotNull($category->image);
        $this->assertTrue(
            Storage::disk('public')->exists($category->image)
        );
    }
// Tests, kas pārbaudā, ka administrators var apskatīt izvēleto kategoriju
    public function test_admin_can_view_category(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create([
            'code' => 'hair',
            'name' => 'Matu kopšana',
            'description' => 'Produkti matu kopšanai.',
        ]);
        $response = $this->actingAs($admin)
            ->get(route('admin.categories.show', $category));
        $response->assertOk();
        $response->assertViewIs('auth.categories.show');
        $response->assertViewHas('category', $category);
    }
// Tests, kas pārbaudā, ka administrators var nokļūt uz kategorijas rediģēšnas skatu
    public function test_admin_can_view_edit_category_form(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create([
            'code' => 'body',
            'name' => 'Ķermeņa kopšana',
            'description' => 'Produkti ķermeņa kopšanai.',
        ]);
        $response = $this->actingAs($admin)
            ->get(route('admin.categories.edit', $category));
        $response->assertOk();
        $response->assertViewIs('auth.categories.form');
        $response->assertViewHas('category', $category);
    }
// Tests, kas pārbaudā, ka administrators var atjaunot kategoriju bez attēla
    public function test_admin_can_update_category_without_image(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create([
            'code' => 'old-code',
            'name' => 'Vecais nosaukums',
            'description' => 'Vecais kategorijas apraksts.',
        ]);
        $response = $this->actingAs($admin)
            ->put(route('admin.categories.update', $category), [
                'code' => 'new-code',
                'name' => 'Jaunais nosaukums',
                'description' => 'Jaunais kategorijas apraksts.',
            ]);
        $response->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'code' => 'new-code',
            'name' => 'Jaunais nosaukums',
            'description' => 'Jaunais kategorijas apraksts.',
        ]);
    }
// Tests, kas pārbaudā, ka administrators var atjaunot kategoriju ar attēlu
    public function test_admin_can_update_category_with_new_image(): void
{
    Storage::fake('public');
    $admin = $this->createAdmin();
    $oldImage = UploadedFile::fake()->image('old-category.jpg');
    $oldImagePath = $oldImage->store('categories', 'public');
    $category = Category::create([
        'code' => 'face',
        'name' => 'Sejas kopšana',
        'description' => 'Produkti sejas kopšanai.',
        'image' => $oldImagePath,
    ]);
    $newImage = UploadedFile::fake()->image('new-category.jpg');
    $response = $this->actingAs($admin)
        ->put(route('admin.categories.update', $category), [
            'code' => 'face',
            'name' => 'Sejas kopšana',
            'description' => 'Atjaunots kategorijas apraksts.',
            'image' => $newImage,
        ]);
    $response->assertRedirect(route('admin.categories.index'));
    $category->refresh();
    $this->assertNotNull($category->image);
    $this->assertTrue(
        Storage::disk('public')->exists($category->image)
    );
    $this->assertFalse(
        Storage::disk('public')->exists($oldImagePath)
    );
}
// Tests, kas pārbaudā, ka administrators var dzēst kategoriju
    public function test_admin_can_delete_category(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create([
            'code' => 'delete-cat',
            'name' => 'Dzēšamā kategorija',
            'description' => 'Šī kategorija tiks dzēsta.',
        ]);
        $response = $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category));
        $response->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('categories', [
            'id' => $category->id,
        ]);
    }
// Tests, kas pārbaudā, ka parasts reģistrēts lietotājs nevar pikļūt administratora skatiem
    public function test_regular_user_cannot_access_category_admin_pages(): void
{
    $user = User::factory()->create();
    $response = $this->actingAs($user)
        ->get(route('admin.categories.index'));
    $response->assertRedirect(route('index'));
    $response->assertSessionHas(
        'warning',
        'Jums nav administratora tiesības!'
    );
}
// Tests, kas pārbaudā, ka viesis nevar pikļūt administratora skatiem
    public function test_guest_cannot_access_category_admin_pages(): void
    {
        $response = $this->get(route('admin.categories.index'));
        $response->assertRedirect(route('login'));
    }
    
}