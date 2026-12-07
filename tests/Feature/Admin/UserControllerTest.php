<?php
namespace Tests\Feature\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class UserControllerTest extends TestCase
{
    use RefreshDatabase;
// Administratora izveidošana
    private function createAdmin(): User
    {
        /** @var User $admin */
        $admin = User::factory()->create();
        $admin->is_admin = 1;
        $admin->save();
        return $admin;
    }
// Tests, kas pārbaudā, ka administrators var pikļūt lietotāju pārvaldības skatam
    public function test_admin_can_view_users_control_page(): void
    {
        $admin = $this->createAdmin();
        User::factory()->count(3)->create();
        $response = $this->actingAs($admin)
            ->get(route('admin.users.control'));
        $response->assertOk();
        $response->assertViewIs('auth.usersControl.control');
        $response->assertViewHas('users');
    }
// Tests, kas pārbaudā, ka administrators var bloķēt lietotāju
    public function test_admin_can_ban_user(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create([
            'banned_at' => null,
        ]);
        $response = $this->actingAs($admin)
            ->post(route('admin.users.toggle-ban', $user));
        $response->assertRedirect(route('admin.users.control'));
        $user->refresh();
        $this->assertNotNull($user->banned_at);
    }
// Tests, kas pārbaudā, ka administrators var atbloķkēt agrāk bloķēto lietotāju
    public function test_admin_can_unban_user(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create([
            'banned_at' => now(),
        ]);
        $response = $this->actingAs($admin)
            ->post(route('admin.users.toggle-ban', $user));
        $response->assertRedirect(route('admin.users.control'));
        $user->refresh();
        $this->assertNull($user->banned_at);
    }
// Tests, kas pārbaudā, ka parasts reģistrēts lietotājs nevar pikļūt administratora lietotāju pārvaldības skatam
    public function test_regular_user_cannot_view_users_control_page(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $response = $this->actingAs($user)
            ->get(route('admin.users.control'));
        $response->assertRedirect(route('index'));
    }
// Tests, kas pārbaudā, ka bloķēts lietotājs nevar pikļūt administratora lietotāju pārvaldības skatam
    public function test_banned_user_cannot_view_users_control_page(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'banned_at' => now(),
        ]);
        $response = $this->actingAs($user)
            ->get(route('admin.users.control'));
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
    }
// Tests, kas pārbaudā, ka viesis nevar pikļūt administratora lietotāju pārvaldības skatam
    public function test_guest_cannot_view_users_control_page(): void
    {
        $response = $this->get(route('admin.users.control'));
        $response->assertRedirect(route('login'));
    }
}