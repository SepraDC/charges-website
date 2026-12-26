<?php

namespace App\Tests;

class AuthenticationTest extends ApiTestCase
{
    public function testAUserLogsInAndIsRecognisedByTheirToken(): void
    {
        $this->createUser('alice');

        $token = $this->logIn('alice');

        $this->client->request('GET', '/verify', ['auth_bearer' => $token]);
        self::assertResponseIsSuccessful();
        self::assertJsonContains(['userIdentifier' => 'alice']);
    }

    public function testAWrongPasswordIsRefused(): void
    {
        $this->createUser('alice');

        $this->client->request('POST', '/auth', [
            'json' => ['username' => 'alice', 'password' => 'wrong'],
        ]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testChargesAreRefusedWithoutAToken(): void
    {
        $this->client->request('GET', '/charges');

        self::assertResponseStatusCodeSame(401);
    }
}
