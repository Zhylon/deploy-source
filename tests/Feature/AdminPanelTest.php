<?php

namespace Tests\Feature;

use App\Filament\AvatarProviders\InitialsAvatarProvider;
use App\Models\User;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    public function test_guests_are_redirected_to_the_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_active_users_can_open_the_panel(): void
    {
        $this->signIn()->get('/admin')->assertOk()->assertSee('Dashboard')->assertSee('Jane Doe');
    }

    public function test_pending_and_deactivated_users_have_no_access(): void
    {
        $this->signIn();
        User::sole()->forceFill(['approved_at' => null])->save();
        $this->signIn()->get('/admin')->assertForbidden()->assertSee('Your account has not been approved yet.');

        User::sole()->forceFill(['approved_at' => now(), 'deactivated_at' => now()])->save();
        $this->signIn()->get('/admin')->assertForbidden()->assertSee('Your account has been deactivated.');
        $this->assertFalse(User::sole()->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_the_session_expires_in_the_panel(): void
    {
        $this->signIn();
        $this->travel(721)->minutes();

        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    #[DataProvider('names')]
    public function test_avatars_are_created_locally(string $name, string $initials): void
    {
        $avatar = (new InitialsAvatarProvider)->get(User::factory()->make(['name' => $name]));

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $avatar);
        $this->assertStringContainsString(">$initials</text>", base64_decode(substr($avatar, 26)));
    }

    /**
     * @return array<int, array{string, string}>
     */
    public static function names(): array
    {
        return [['Jane Doe', 'JD'], ['jane von doe', 'JD'], ['Örjan', 'Ö'], ['<Jane> &', '&lt;&amp;']];
    }
}
