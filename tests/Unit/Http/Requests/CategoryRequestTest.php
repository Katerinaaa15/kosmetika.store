<?php
namespace Tests\Unit\Http\Requests;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Mockery;
use Tests\TestCase;
/**
 * CategoryRequest validācijas noteikumu testi.
 */
class CategoryRequestTest extends TestCase
{
    // Katra testa ieraksti tiek atcelti, lai tie neietekmētu citus testus
    use RefreshDatabase;

    // Pieprasījums ir atļauts (piekļuvi ierobežo starpprogrammatūra, nevis šī klase)
    public function test_request_is_authorized(): void
    {
        $request = new CategoryRequest();

        $this->assertTrue($request->authorize());
    }

    // Derīgi kategorijas dati iziet validāciju
    public function test_valid_category_data_passes_validation(): void
    {
        $request = CategoryRequest::create(
            '/admin/categories',
            'POST'
        );
        // Maršruts tiek imitēts (mock), lai noteikumi zinātu, ka tiek veikta izveide (store)
        $route = Mockery::mock();
        $route->shouldReceive('named')
            ->once()
            ->with('admin.categories.store')
            ->andReturn(true);

        $request->setRouteResolver(function () use ($route) {
            return $route;
        });

        $validator = Validator::make(
            [
                'code' => 'new-category',
                'name' => 'New Category',
                'description' => 'Category description',
            ],
            $request->rules()
        );

        $this->assertFalse($validator->fails());
    }

    // Izveidojot kategoriju, kods nedrīkst atkārtoties (unikālums)
    public function test_duplicate_category_code_fails_on_store(): void
    {
        Category::create([
            'code' => 'existing-category',
            'name' => 'Existing Category',
            'description' => 'Existing category description',
        ]);

        $request = CategoryRequest::create(
            '/admin/categories',
            'POST'
        );

        $route = Mockery::mock();
        $route->shouldReceive('named')
            ->once()
            ->with('admin.categories.store')
            ->andReturn(true);

        $request->setRouteResolver(function () use ($route) {
            return $route;
        });

        $validator = Validator::make(
            [
                'code' => 'existing-category',
                'name' => 'New Category',
                'description' => 'Category description',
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