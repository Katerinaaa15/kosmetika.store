<?php
namespace Tests\Unit\Providers;
use App\Models\Category;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Tests\TestCase;
/**
 * AppServiceProvider testi: kategoriju kopīgošana skatiem un Blade direktīva @admin.
 */
class AppServiceProviderTest extends TestCase
{
    use RefreshDatabase;
    // Kategorijas ir pieejamas visiem skatiem (navigācijas izvēlnei) un sakārtotas pēc nosaukuma
    public function test_categories_are_shared_with_views(): void
    {
        Category::create([
            'code' => 'z-category',
            'name' => 'Z Category',
            'description' => 'Category description',
        ]);

        Category::create([
            'code' => 'a-category',
            'name' => 'A Category',
            'description' => 'Category description',
        ]);

        (new AppServiceProvider($this->app))->boot();

        $shared = View::getShared();

        $this->assertArrayHasKey('categories', $shared);
        $this->assertCount(2, $shared['categories']);

        $this->assertSame(
            'A Category',
            $shared['categories']->first()->name
        );

        $this->assertSame(
            'Z Category',
            $shared['categories']->last()->name
        );
    }

    // Direktīva @admin administratoram atgriež true
    public function test_admin_blade_directive_returns_true_for_admin(): void
    {
        $user = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => 'password',
        ]);

        $user->is_admin = 1;
        $user->save();

        $this->actingAs($user);

        $this->assertTrue(
            Blade::check('admin')
        );
    }

    // Direktīva @admin parastam lietotājam atgriež false
    public function test_admin_blade_directive_returns_false_for_non_admin(): void
    {
        $user = User::create([
            'name' => 'Regular User',
            'email' => 'user@test.com',
            'password' => 'password',
        ]);

        $user->is_admin = 0;
        $user->save();

        $this->actingAs($user);

        $this->assertFalse(
            Blade::check('admin')
        );
    }
}
