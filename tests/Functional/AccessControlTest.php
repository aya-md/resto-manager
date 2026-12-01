<?php

namespace App\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Contrôle d'accès par rôle (R7), avec de vraies requêtes HTTP.
 */
final class AccessControlTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    private function loginAs(string $role): void
    {
        $user = (new User())
            ->setEmail(strtolower(substr($role, 5)).'@test.local')
            ->setFullName('Test '.$role)
            ->setRoles([$role])
            ->setPassword('inutile-ici');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($user);
        $entityManager->flush();

        $this->client->loginUser($user);
    }

    public function testTheLoginPageIsPublic(): void
    {
        $this->client->request('GET', '/login');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[name="_username"]');
    }

    public function testAnAnonymousVisitorIsSentToTheLoginPage(): void
    {
        $this->client->request('GET', '/admin');

        self::assertResponseRedirects();
        self::assertStringEndsWith('/login', (string) $this->client->getResponse()->headers->get('Location'));
    }

    public function testAWaiterCannotOpenTheBackOffice(): void
    {
        $this->loginAs(User::ROLE_WAITER);

        $this->client->request('GET', '/admin');

        self::assertResponseStatusCodeSame(403);
    }

    public function testTheKitchenCannotOpenTheFloorScreen(): void
    {
        $this->loginAs(User::ROLE_KITCHEN);

        $this->client->request('GET', '/salle');

        self::assertResponseStatusCodeSame(403);
    }

    public function testTheManagerCanOpenEveryScreen(): void
    {
        $this->loginAs(User::ROLE_MANAGER);

        foreach (['/salle', '/cuisine'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful(sprintf('Le gérant doit pouvoir ouvrir %s.', $url));
        }
    }

    public static function landingPages(): iterable
    {
        yield 'gérant → tableau de bord' => [User::ROLE_MANAGER, '/tableau-de-bord'];
        yield 'cuisine → écran cuisine' => [User::ROLE_KITCHEN, '/cuisine'];
        yield 'serveur → écran de salle' => [User::ROLE_WAITER, '/salle'];
    }

    #[DataProvider('landingPages')]
    public function testEachRoleLandsOnItsOwnScreen(string $role, string $expectedPath): void
    {
        $this->loginAs($role);

        $this->client->request('GET', '/');

        self::assertResponseRedirects();
        self::assertStringEndsWith($expectedPath, (string) $this->client->getResponse()->headers->get('Location'));
    }
}
