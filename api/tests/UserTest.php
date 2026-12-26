<?php

namespace App\Tests;

class UserTest extends ApiTestCase
{
    public function testAUserReadsTheirOwnAccountWithoutItsSecrets(): void
    {
        $alice = $this->createUser('alice');
        $alice->setEmail('alice@example.com');
        $alice->setResetPasswordToken('reset-token');
        $this->save($alice);

        $account = $this->client->request('GET', '/users/'.$alice->getId(), [
            'auth_bearer' => $this->logIn('alice'),
        ])->toArray();

        self::assertSame([
            'id' => $alice->getId(),
            'username' => 'alice',
            'roles' => ['ROLE_USER'],
        ], array_filter($account, static fn (string $key) => !str_starts_with($key, '@'), ARRAY_FILTER_USE_KEY));
    }

    public function testAUserCannotReadAnotherUsersAccount(): void
    {
        $alice = $this->createUser('alice');
        $this->createUser('bob');

        $this->client->request('GET', '/users/'.$alice->getId(), [
            'auth_bearer' => $this->logIn('bob'),
        ]);

        self::assertResponseStatusCodeSame(403);
    }
}
