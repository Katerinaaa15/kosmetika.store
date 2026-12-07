<?php
namespace Tests\Unit\Auth;
use App\Http\Controllers\Auth\RegisterController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
/**
 * RegisterController testi. Aizsargātās metodes (redirectTo, validator, create) tiek izsauktas ar Reflection.
 */
class RegisterControllerTest extends TestCase
{
    use RefreshDatabase;

    // Administratoram pēc reģistrācijas tiek atgriezts maršruts "home"
    public function test_redirect_to_returns_home_route_for_admin(): void
    {
        $admin = new User();
        $admin->is_admin = 1;

        $this->actingAs($admin);

        $controller = new RegisterController();

        $method = new \ReflectionMethod(RegisterController::class, 'redirectTo');
        $method->setAccessible(true);

        $result = $method->invoke($controller);

        $this->assertSame(
            route('home'),
            $result
        );
    }

    // Parastais lietotājs pēc reģistrācijas tiek novirzīts uz savu pasūtījumu sarakstu
    public function test_redirect_to_returns_person_orders_route_for_regular_user(): void
    {
        $user = new User();
        $user->is_admin = 0;

        $this->actingAs($user);

        $controller = new RegisterController();

        $method = new \ReflectionMethod(RegisterController::class, 'redirectTo');
        $method->setAccessible(true);

        $result = $method->invoke($controller);

        $this->assertSame(
            route('person.orders.index'),
            $result
        );
    }

    // Validators neatrod kļūdu, ja visi reģistrācijas dati ir derīgi
    public function test_validator_accepts_valid_registration_data(): void
    {
        $controller = new RegisterController();
        $data = [
            'name' => 'Test User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
        $method = new \ReflectionMethod(RegisterController::class, 'validator');
        $method->setAccessible(true);
        $validator = $method->invoke($controller, $data);
        $this->assertFalse($validator->fails());
    }

    // Vārds ir obligāts
    public function test_validator_requires_name(): void
    {
        $controller = new RegisterController();
        $data = [
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
        $method = new \ReflectionMethod(RegisterController::class, 'validator');
        $method->setAccessible(true);
        $validator = $method->invoke($controller, $data);
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('name'));
    }

    // E-pastam jāatbilst e-pasta formātam
    public function test_validator_requires_valid_email(): void
    {
        $controller = new RegisterController();

        $data = [
            'name' => 'Test User',
            'email' => 'invalid-email',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $method = new \ReflectionMethod(RegisterController::class, 'validator');
        $method->setAccessible(true);

        $validator = $method->invoke($controller, $data);

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('email'));
    }

    // E-pastam jābūt unikālam: sistēmā jau esošs e-pasts nav atļauts
    public function test_validator_requires_unique_email(): void
    {
        User::create([
            'name' => 'Existing User',
            'email' => 'existing@example.com',
            'password' => 'password123',
        ]);

        $controller = new RegisterController();

        $data = [
            'name' => 'New User',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $method = new \ReflectionMethod(RegisterController::class, 'validator');
        $method->setAccessible(true);

        $validator = $method->invoke($controller, $data);
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('email'));
    }

    // Parolei jābūt vismaz 8 rakstzīmēm
    public function test_validator_requires_password_of_at_least_eight_characters(): void
    {
        $controller = new RegisterController();

        $data = [
            'name' => 'Test User',
            'email' => 'newuser@example.com',
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ];

        $method = new \ReflectionMethod(RegisterController::class, 'validator');
        $method->setAccessible(true);

        $validator = $method->invoke($controller, $data);
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('password'));
    }

    // Paroles apstiprinājumam jāsakrīt ar paroli
    public function test_validator_requires_password_confirmation(): void
    {
        $controller = new RegisterController();

        $data = [
            'name' => 'Test User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'different-password',
        ];

        $method = new \ReflectionMethod(RegisterController::class, 'validator');
        $method->setAccessible(true);
        $validator = $method->invoke($controller, $data);
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('password'));
    }

    // Lietotājs tiek izveidots, un parole tiek saglabāta šifrētā (hash) veidā, nevis atklātā tekstā
    public function test_create_creates_user_with_hashed_password(): void
    {
        $controller = new RegisterController();

        $data = [
            'name' => 'Test User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
        ];

        $method = new \ReflectionMethod(RegisterController::class, 'create');
        $method->setAccessible(true);
        $user = $method->invoke($controller, $data);
        $this->assertInstanceOf(User::class, $user);
        $this->assertSame('Test User', $user->name);
        $this->assertSame('newuser@example.com', $user->email);
        $this->assertNotSame('password123', $user->password);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    // Pilna reģistrācija (POST /register): lietotājs tiek saglabāts datubāzē un novirzīts uz pasūtījumiem
    public function test_registration_creates_user(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $this->assertDatabaseHas('users', [
            'name' => 'Test User',
            'email' => 'newuser@example.com',
        ]);

        $response->assertRedirect(
            route('person.orders.index')
        );
    }
}
