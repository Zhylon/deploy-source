<?php

namespace Tests\Feature\Login;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;

class RoleMappingTest extends LoginTestCase
{
    /**
     * @param  array<string, mixed>  $raw
     */
    private function loginAs(string $provider, array $raw = [], array $claims = []): User
    {
        $this->provider = $provider;
        $this->configure(['allowed_domains' => null, 'allowed_users' => 'jane@example.com']);
        $this->fakeIdentity(raw: $raw + ['email_verified' => true, 'confirmed_at' => '2020-01-01'], claims: $claims);
        $this->assertLoginAccepted();

        return User::sole();
    }

    #[DataProvider('defaultRoles')]
    public function test_new_users_get_the_default_role(?string $configured, Role $expected): void
    {
        config(['login.default_role' => $configured]);

        $this->assertSame($expected, $this->loginAs('bitbucket')->role);
    }

    /**
     * @return array<int, array{?string, Role}>
     */
    public static function defaultRoles(): array
    {
        return [['reader', Role::Reader], ['developer', Role::Developer], [null, Role::Reader], ['root', Role::Reader]];
    }

    public function test_the_default_configuration_creates_readers(): void
    {
        $this->assertSame(Role::Reader, $this->loginAs('bitbucket')->role);
    }

    public function test_github_teams_and_organizations_are_mapped(): void
    {
        config(['login.role_mapping' => 'github:zhylon=developer, github:zhylon/ops=admin']);
        $organization = ['api.github.com/user/memberships/orgs/zhylon' => Http::response(['state' => 'active'])];

        $this->fakeHttp($organization);
        $this->assertSame(Role::Developer, $this->loginAs('github')->role);

        User::query()->delete();
        $this->fakeHttp($organization + ['api.github.com/orgs/zhylon/teams/ops/memberships/jane' => Http::response(['state' => 'active'])]);
        $this->assertSame(Role::Admin, $this->loginAs('github')->role);

        User::query()->delete();
        $this->fakeHttp(['api.github.com/user/memberships/orgs/zhylon' => Http::response(['state' => 'pending'])]);
        $this->assertSame(Role::Reader, $this->loginAs('github')->role);
    }

    public function test_gitlab_groups_are_mapped(): void
    {
        config(['login.role_mapping' => 'gitlab:Zhylon/Ops=admin']);
        $this->fakeHttp(['gitlab.com/oauth/userinfo' => Http::response(['groups' => ['zhylon', 'zhylon/ops']])]);

        $this->assertSame(Role::Admin, $this->loginAs('gitlab')->role);
    }

    public function test_gitea_organizations_are_mapped(): void
    {
        config(['login.role_mapping' => 'gitea:zhylon=developer', 'services.gitea.instance_uri' => 'https://gitea.com/']);
        $this->fakeHttp([
            'gitea.com/api/v1/user/emails' => Http::response([['email' => 'jane@example.com', 'verified' => true]]),
            'gitea.com/api/v1/user/orgs*' => Http::response([['username' => 'Zhylon']]),
        ]);

        $this->assertSame(Role::Developer, $this->loginAs('gitea')->role);
    }

    public function test_microsoft_groups_are_mapped(): void
    {
        config(['login.role_mapping' => 'microsoft:ABC-123=developer', 'services.microsoft.tenant' => 'tenant']);

        $this->assertSame(Role::Developer, $this->loginAs('microsoft', claims: ['groups' => ['abc-123']])->role);
    }

    public function test_oidc_groups_are_mapped(): void
    {
        config(['login.role_mapping' => 'keycloak:/deployers=developer']);

        $this->assertSame(Role::Developer, $this->loginAs('keycloak', ['groups' => ['/Deployers']])->role);
    }

    public function test_groups_of_other_providers_and_invalid_roles_are_ignored(): void
    {
        config(['login.role_mapping' => 'oidc:deployers=admin,keycloak:deployers=root,keycloak:deployers,=admin']);

        $this->assertSame(Role::Reader, $this->loginAs('keycloak', ['groups' => ['deployers']])->role);
    }

    public function test_the_role_of_existing_users_is_kept(): void
    {
        config(['login.role_mapping' => 'keycloak:deployers=admin']);
        User::factory()->create(['email' => 'jane@example.com']);

        $this->assertSame(Role::Reader, $this->loginAs('keycloak', ['groups' => ['deployers']])->role);
    }

    public function test_deactivated_users_can_not_sign_in(): void
    {
        $this->provider = 'bitbucket';
        $this->configure(['allowed_users' => 'jane@example.com']);
        $this->fakeIdentity();
        User::factory()->create(['email' => 'jane@example.com'])->forceFill(['deactivated_at' => now()])->save();

        $this->get('/login/callback/bitbucket')->assertRedirect(route('login'))->assertSessionHasErrors('login');

        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['type' => 'login_rejected']);
    }
}
