<?php

namespace App\Tests;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase as BaseApiTestCase;
use ApiPlatform\Symfony\Bundle\Test\Client;
use App\Entity\Bank;
use App\Entity\Charge;
use App\Entity\ChargeType;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Drives the API over HTTP against the test database, emptied before each test.
 */
abstract class ApiTestCase extends BaseApiTestCase
{
    protected const PASSWORD = '$3CR3T';

    protected static ?bool $alwaysBootKernel = true;

    protected Client $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();

        foreach ([Charge::class, ChargeType::class, Bank::class, User::class] as $entity) {
            $this->entityManager()->createQuery("DELETE FROM $entity")->execute();
        }
    }

    protected function createUser(string $username): User
    {
        $user = new User();
        $user->setUsername($username);
        $user->setPassword(
            self::getContainer()->get('security.user_password_hasher')->hashPassword($user, self::PASSWORD)
        );
        $this->save($user);

        return $user;
    }

    protected function logIn(string $username): string
    {
        $response = $this->client->request('POST', '/auth', [
            'json' => ['username' => $username, 'password' => self::PASSWORD],
        ]);

        return $response->toArray()['token'];
    }

    protected function save(object ...$entities): void
    {
        foreach ($entities as $entity) {
            $this->entityManager()->persist($entity);
        }
        $this->entityManager()->flush();
    }

    private function entityManager(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
