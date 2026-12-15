<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

/**
 * Removes an admin account for good and signs it out everywhere. The email must
 * match the id, so a mistyped id cannot delete the wrong person, and the last
 * account is never deleted, so the admin cannot be locked out.
 */
#[Title('Delete admin user')]
#[IsDestructive]
class DeleteAdminUser extends BaseTool
{
    public function description(): string
    {
        return 'Permanently delete an admin account and end its sign-ins. '
            .'Give both the id and the email (from list-admin-users); they must belong to the same account. '
            .'The last remaining account cannot be deleted.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('The account id.')->required(),
            'email' => $schema->string()->description('The account email, as a check.')->required(),
        ];
    }

    protected function run(array $arguments): Response
    {
        $user = User::find($arguments['id'] ?? null);

        if (! $user || strcasecmp($user->email, (string) ($arguments['email'] ?? '')) !== 0) {
            return Response::error('No admin account has id '.($arguments['id'] ?? 'null')
                .' and email '.($arguments['email'] ?? 'null').'. Check list-admin-users.');
        }

        if (User::count() <= 1) {
            return Response::error('This is the last admin account; deleting it would lock everybody out.');
        }

        DB::transaction(function () use ($user) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->delete();
        });

        return Response::json(['deleted' => true, 'id' => $user->id, 'name' => $user->name, 'email' => $user->email]);
    }
}
