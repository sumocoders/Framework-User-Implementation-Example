<?php

namespace App\Tests\Security\Mcp;

use App\Entity\Mcp\McpToken;
use App\Entity\User\User;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends real requests to /_mcp, so the firewall, the authenticator and the user checker work together.
 */
class McpFirewallTest extends KernelTestCase
{
    // @mago-expect lint:no-literal-password
    private const string PLAIN_TOKEN = 'mcp_secret';

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = static::getContainer()->get('doctrine.orm.entity_manager');
    }

    public function testValidTokenReachesTheEndpoint(): void
    {
        $token = $this->createToken($this->createConfirmedUser());

        $response = $this->initialize('Bearer ' . self::PLAIN_TOKEN);

        static::assertSame(Response::HTTP_OK, $response->getStatusCode(), (string) $response->getContent());
        static::assertNotNull($token->getLastUsedAt());
    }

    /**
     * @return iterable<string, array{string|null}>
     */
    public static function invalidHeaders(): iterable
    {
        yield 'no header' => [null];
        yield 'other scheme' => ['Basic dXNlcjpwYXNz'];
        yield 'unknown token' => ['Bearer unknown'];
    }

    #[DataProvider('invalidHeaders')]
    public function testRejectsRequestWithoutValidToken(?string $authorization): void
    {
        $this->createToken($this->createConfirmedUser());

        $response = $this->initialize($authorization);

        static::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        static::assertSame('Bearer', $response->headers->get('WWW-Authenticate'));
    }

    public function testRejectsTokenOfDisabledUser(): void
    {
        $user = $this->createConfirmedUser();
        $user->disable();
        $this->createToken($user);

        $response = $this->initialize('Bearer ' . self::PLAIN_TOKEN);

        static::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    }

    public function testRejectsTokenOfUnconfirmedUser(): void
    {
        $user = new User('user@example.com', []);
        $user->requestConfirmation();
        $this->createToken($user);

        $response = $this->initialize('Bearer ' . self::PLAIN_TOKEN);

        static::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    }

    public function testKeepsAPendingPasswordReset(): void
    {
        $user = $this->createConfirmedUser();
        $user->requestPassword();
        $this->createToken($user);

        $this->initialize('Bearer ' . self::PLAIN_TOKEN);

        static::assertNotNull($user->getPasswordResetToken());
    }

    private function createConfirmedUser(): User
    {
        $user = new User('user@example.com', []);
        $user->confirm();

        return $user;
    }

    private function createToken(User $user): McpToken
    {
        $token = new McpToken($user, 'Laptop', McpToken::hash(self::PLAIN_TOKEN), new \DateTimeImmutable());
        $this->entityManager->persist($user);
        $this->entityManager->persist($token);
        $this->entityManager->flush();

        return $token;
    }

    private function initialize(?string $authorization): Response
    {
        $request = Request::create(
            'http://localhost/_mcp',
            'POST',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json, text/event-stream',
            ],
            content: json_encode(
                [
                    'jsonrpc' => '2.0',
                    'id' => 1,
                    'method' => 'initialize',
                    'params' => [
                        'protocolVersion' => '2025-06-18',
                        'capabilities' => new \stdClass(),
                        'clientInfo' => ['name' => 'test', 'version' => '1.0'],
                    ],
                ],
                JSON_THROW_ON_ERROR,
            ),
        );
        if ($authorization !== null) {
            $request->headers->set('Authorization', $authorization);
        }

        $kernel = self::$kernel ?? throw new \LogicException('The kernel is not booted.');

        return $kernel->handle($request);
    }
}
