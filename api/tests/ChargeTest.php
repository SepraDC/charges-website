<?php

namespace App\Tests;

use App\Entity\Bank;
use App\Entity\ChargeType;
use App\Entity\User;
use Symfony\Contracts\HttpClient\ResponseInterface;

class ChargeTest extends ApiTestCase
{
    private User $alice;
    private Bank $bank;
    private ChargeType $chargeType;
    private string $aliceToken;
    private string $bobToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->alice = $this->createUser('alice');
        $this->createUser('bob');
        $this->bank = (new Bank())->setName('Ma Banque')->setAbbreviation('MBQ');
        $this->chargeType = (new ChargeType())->setName('Logement');
        $this->save($this->bank, $this->chargeType);

        $this->aliceToken = $this->logIn('alice');
        $this->bobToken = $this->logIn('bob');
    }

    public function testAChargeCreatedInAnotherUsersNameBelongsToItsAuthor(): void
    {
        $this->createCharge($this->bobToken, ['user' => $this->iri($this->alice)]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame([], $this->chargeNames($this->aliceToken));
        self::assertSame(['Loyer'], $this->chargeNames($this->bobToken));
    }

    public function testAUserCannotHandTheirChargeOverToAnotherUser(): void
    {
        $charge = $this->createCharge($this->bobToken)->toArray();

        $this->updateCharge($this->bobToken, $charge['@id'], ['user' => $this->iri($this->alice)]);

        self::assertSame([], $this->chargeNames($this->aliceToken));
        self::assertSame(['Loyer'], $this->chargeNames($this->bobToken));
    }

    public function testAReplacedChargeStaysItsAuthors(): void
    {
        $charge = $this->createCharge($this->bobToken)->toArray();

        $this->client->request('PUT', $charge['@id'], [
            'auth_bearer' => $this->bobToken,
            'headers' => ['Content-Type' => 'application/ld+json'],
            'json' => ['name' => 'Loyer révisé'] + $this->validCharge(),
        ]);

        self::assertResponseIsSuccessful();
        self::assertSame(['Loyer révisé'], $this->chargeNames($this->bobToken));
    }

    public function testAUserNeitherSeesNorChangesAnotherUsersCharge(): void
    {
        $iri = $this->createCharge($this->bobToken)->toArray()['@id'];

        $this->client->request('GET', $iri, ['auth_bearer' => $this->aliceToken]);
        self::assertResponseStatusCodeSame(404);
        $this->updateCharge($this->aliceToken, $iri, ['name' => 'Piraté']);
        self::assertResponseStatusCodeSame(404);
        $this->client->request('DELETE', $iri, ['auth_bearer' => $this->aliceToken]);
        self::assertResponseStatusCodeSame(404);

        self::assertSame(['Loyer'], $this->chargeNames($this->bobToken));
    }

    public function testResettingChargesLeavesOtherUsersChargesPaid(): void
    {
        $this->createCharge($this->aliceToken, ['state' => true]);
        $this->createCharge($this->bobToken, ['state' => true]);

        $this->client->request('PATCH', '/charges/reset', [
            'auth_bearer' => $this->aliceToken,
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => new \stdClass(),
        ]);

        self::assertResponseIsSuccessful();
        self::assertSame([false], array_column($this->charges($this->aliceToken), 'state'));
        self::assertSame([true], array_column($this->charges($this->bobToken), 'state'));
    }

    public function testAChargeOfAThousandEurosOrMoreIsSaved(): void
    {
        $this->createCharge($this->bobToken, ['amount' => '1250.75']);

        self::assertResponseStatusCodeSame(201);
        self::assertEquals([1250.75], array_column($this->charges($this->bobToken), 'amount'));
    }

    /**
     * @dataProvider invalidAmounts
     */
    public function testAnAmountThatCannotBeSavedIsRefused(string $amount): void
    {
        $this->createCharge($this->bobToken, ['amount' => $amount]);

        self::assertResponseStatusCodeSame(422);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidAmounts(): iterable
    {
        yield 'zero' => ['0'];
        yield 'negative' => ['-5'];
        yield 'more than the database holds' => ['100000000'];
    }

    /**
     * @param array<string, mixed> $values
     */
    private function createCharge(string $token, array $values = []): ResponseInterface
    {
        return $this->client->request('POST', '/charges', [
            'auth_bearer' => $token,
            'headers' => ['Content-Type' => 'application/ld+json'],
            'json' => $values + $this->validCharge(),
        ]);
    }

    /**
     * @param array<string, mixed> $values
     */
    private function updateCharge(string $token, string $iri, array $values): ResponseInterface
    {
        return $this->client->request('PATCH', $iri, [
            'auth_bearer' => $token,
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => $values,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validCharge(): array
    {
        return [
            'name' => 'Loyer',
            'amount' => '650.50',
            'state' => false,
            'bank' => $this->iri($this->bank),
            'chargeType' => $this->iri($this->chargeType),
            'dayOfWithdrawal' => 5,
        ];
    }

    /**
     * @return list<string>
     */
    private function chargeNames(string $token): array
    {
        return array_column($this->charges($token), 'name');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function charges(string $token): array
    {
        return $this->client->request('GET', '/charges', ['auth_bearer' => $token])->toArray()['member'];
    }

    private function iri(object $resource): string
    {
        return (string) $this->getIriFromResource($resource);
    }
}
