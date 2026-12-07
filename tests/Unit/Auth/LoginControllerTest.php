<?php
namespace Tests\Unit\Auth;
use App\Http\Controllers\Auth\LoginController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
/**
 * LoginController testi. Aizsargātās metodes (redirectTo, credentials) tiek izsauktas ar Reflection.
 */
class LoginControllerTest extends TestCase
{
    use RefreshDatabase;
    // Administrators pēc pieslēgšanās tiek novirzīts uz kategoriju pārvaldību
    public function test_redirect_to_returns_admin_categories_route_for_admin(): void
    {
        $admin = new User();
        $admin->is_admin = 1;
        $this->actingAs($admin);
        $controller = new LoginController();
        $method = new \ReflectionMethod(LoginController::class, 'redirectTo');
        $method->setAccessible(true);
        $result = $method->invoke($controller);
        $this->assertSame(
            route('admin.categories.index'),
            $result
        );
    }
    // Parastais lietotājs tiek novirzīts uz savu pasūtījumu sarakstu
    public function test_redirect_to_returns_person_orders_route_for_regular_user(): void
    {
        $user = new User();
        $user->is_admin = 0;
        $this->actingAs($user);
        $controller = new LoginController();
        $method = new \ReflectionMethod(LoginController::class, 'redirectTo');
        $method->setAccessible(true);
        $result = $method->invoke($controller);
        $this->assertSame(
            route('person.orders.index'),
            $result
        );
    }
    // Pieteikšanās dati: e-pasts, parole un obligāts nosacījums banned_at = null
    public function test_credentials_include_email_and_password(): void
    {
        $controller = new LoginController();
        $request = Request::create('/login', 'POST', [
            'email' => 'user@example.com',
            'password' => 'password123',
        ]);

        $method = new \ReflectionMethod(LoginController::class, 'credentials');
        $method->setAccessible(true);
        $result = $method->invoke($controller, $request);
        $this->assertSame([
            'email' => 'user@example.com',
            'password' => 'password123',
            'banned_at' => null,
        ], $result);
    }
    // Pieprasījumā iesūtīta banned_at vērtība netiek ņemta vērā: bloķēts lietotājs nevar pieteikties
    public function test_credentials_always_require_banned_at_to_be_null(): void
    {
        $controller = new LoginController();
        $request = Request::create('/login', 'POST', [
            'email' => 'user@example.com',
            'password' => 'password123',
            'banned_at' => '2026-01-01 00:00:00',
        ]);
        $method = new \ReflectionMethod(LoginController::class, 'credentials');
        $method->setAccessible(true);
        $result = $method->invoke($controller, $request);
        $this->assertNull($result['banned_at']);
    }
    // Pilna pieteikšanās (POST /login): parasts lietotājs ar pareizu paroli
    public function test_regular_user_with_correct_password_can_be_authenticated(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'user@example.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(
            route('person.orders.index')
        );
    }

    // Pilna pieteikšanās: administrators tiek novirzīts uz administrēšanas paneli
    public function test_admin_with_correct_password_is_redirected_to_admin_categories(): void
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
        ]);
        $admin->is_admin = 1;
        $admin->save();
        $response = $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);
        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(
            route('admin.categories.index')
        );
    }
    // Jau pieteicies lietotājs tiek pārvirzīts prom no pieteikšanās lapas (guest starpprogrammatūra)
    public function test_user_cannot_access_login_when_already_authenticated(): void
    {
        $user = User::create([
            'name' => 'Authenticated User',
            'email' => 'authenticated@example.com',
            'password' => Hash::make('password123'),
        ]);

        $this->actingAs($user);
        $response = $this->get('/login');
        $response->assertRedirect();
    }
}
