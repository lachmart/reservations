<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminUsersMcpTest extends TestCase
{
    use RefreshDatabase;

    private function callTool(string $tool, array $arguments = [])
    {
        config(['mcp.token' => 'secret']);

        return $this->withToken('secret')->postJson('/mcp/admin', [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call',
            'params' => ['name' => $tool, 'arguments' => $arguments],
        ])->assertOk();
    }

    private function payload($response): array
    {
        $this->assertFalse((bool) $response->json('result.isError'), (string) $response->json('result.content.0.text'));

        return json_decode((string) $response->json('result.content.0.text'), true);
    }

    private function addSession(User $user): void
    {
        DB::table('sessions')->insert([
            'id' => 'sess-'.$user->id, 'user_id' => $user->id, 'ip_address' => '127.0.0.1',
            'user_agent' => 'test', 'payload' => '', 'last_activity' => now()->timestamp,
        ]);
    }

    public function test_list_shows_every_admin_account_without_secrets(): void
    {
        User::factory()->create(['name' => 'Test User', 'email' => 'test@example.com']);
        User::factory()->create(['name' => 'Martin', 'email' => 'martin@example.test']);

        $response = $this->callTool('list-admin-users');
        $users = $this->payload($response)['users'];

        $this->assertSame(['test@example.com', 'martin@example.test'], array_column($users, 'email'));
        $this->assertSame(['id', 'name', 'email', 'created_at'], array_keys($users[0]));
        $this->assertStringNotContainsString('password', (string) $response->json('result.content.0.text'));
    }

    public function test_delete_removes_the_account_and_signs_it_out(): void
    {
        $test = User::factory()->create(['email' => 'test@example.com']);
        $keep = User::factory()->create(['email' => 'martin@example.test']);
        $this->addSession($test);
        $this->addSession($keep);
        DB::table('password_reset_tokens')->insert(['email' => 'test@example.com', 'token' => 'x', 'created_at' => now()]);

        $result = $this->payload($this->callTool('delete-admin-user', ['id' => $test->id, 'email' => 'test@example.com']));

        $this->assertTrue($result['deleted']);
        $this->assertSame([$keep->id], User::pluck('id')->all());
        $this->assertSame([$keep->id], DB::table('sessions')->pluck('user_id')->all());
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
    }

    public function test_delete_refuses_when_the_email_does_not_match_the_id(): void
    {
        $test = User::factory()->create(['email' => 'test@example.com']);
        User::factory()->create(['email' => 'martin@example.test']);

        $response = $this->callTool('delete-admin-user', ['id' => $test->id, 'email' => 'martin@example.test']);

        $this->assertTrue((bool) $response->json('result.isError'));
        $this->assertSame(2, User::count());
    }

    public function test_delete_refuses_the_last_remaining_account(): void
    {
        $only = User::factory()->create(['email' => 'martin@example.test']);

        $response = $this->callTool('delete-admin-user', ['id' => $only->id, 'email' => 'martin@example.test']);

        $this->assertTrue((bool) $response->json('result.isError'));
        $this->assertSame(1, User::count());
    }
}
