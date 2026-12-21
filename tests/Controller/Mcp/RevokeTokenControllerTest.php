<?php

namespace App\Tests\Controller\Mcp;

use App\Entity\Mcp\McpToken;
use App\Entity\User\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

/**
 * Posts the revoke form as the token page renders it, so the template and the CSRF check have to agree.
 */
class RevokeTokenControllerTest extends KernelTestCase
{
    public function testRevokesWithTheFormOfTheTokenPage(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get('doctrine.orm.entity_manager');
        static::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $user = new User('user@example.com', ['ROLE_USER']);
        $user->confirm();
        $token = new McpToken($user, 'Laptop', McpToken::hash('mcp_secret'), new \DateTimeImmutable());
        $entityManager->persist($user);
        $entityManager->persist($token);
        $entityManager->flush();
        $tokenId = (int) $token->getId();

        $session = new Session(new MockArraySessionStorage());
        $session->set('_security_main', serialize(new UsernamePasswordToken($user, 'main', $user->getRoles())));

        $page = $this->send($session, 'GET', '/nl/user/mcp-tokens');
        static::assertSame(Response::HTTP_OK, $page->getStatusCode());
        $matches = [];
        static::assertSame(1, preg_match(
            '/name="revoke_mcp_token\[_token\]" value="([^"]+)"/',
            (string) $page->getContent(),
            $matches,
        ));

        // A browser that sent a double-submit token before, as after using the create form.
        $session->set('csrf-token', 2);
        $this->send($session, 'POST', '/nl/user/mcp-tokens/' . $tokenId . '/revoke', [
            'revoke_mcp_token' => ['_token' => $matches[1] ?? ''],
        ]);

        static::assertNull($entityManager->find(McpToken::class, $tokenId));
    }

    /**
     * @param array<string, array<string, string>> $parameters
     */
    private function send(Session $session, string $method, string $path, array $parameters = []): Response
    {
        $request = Request::create('https://localhost' . $path, $method, $parameters);
        $request->headers->set('Origin', 'https://localhost');
        $request->cookies->set($session->getName(), 'test');
        $request->setSession($session);

        static::assertNotNull(self::$kernel);

        return self::$kernel->handle($request);
    }
}
