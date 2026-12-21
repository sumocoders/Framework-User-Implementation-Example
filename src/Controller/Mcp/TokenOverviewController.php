<?php

declare(strict_types=1);

namespace App\Controller\Mcp;

use App\Entity\User\User;
use App\Message\Mcp\CreateMcpToken;
use App\Repository\Mcp\McpTokenRepository;
use SumoCoders\FrameworkCoreBundle\Attribute\Breadcrumb;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\HandleTrait;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/user/mcp-tokens', name: 'user_mcp_tokens')]
#[IsGranted('ROLE_USER')]
final class TokenOverviewController extends AbstractController
{
    use HandleTrait;

    public function __construct(
        private readonly McpTokenRepository $tokenRepository,
        MessageBusInterface $messageBus,
        private readonly TranslatorInterface $translator,
        private readonly SluggerInterface $slugger,
        #[Autowire(env: 'resolve:SITE_TITLE')]
        private readonly string $applicationName,
    ) {
        $this->messageBus = $messageBus;
    }

    #[Breadcrumb('MCP tokens')]
    public function __invoke(
        Request $request,
        #[CurrentUser]
        User $user,
    ): Response {
        $message = new CreateMcpToken($user);
        $form = $this->createForm(CreateMcpToken::class, $message);
        $form->handleRequest($request);

        // No redirect: a flash message would store the plain token in the session.
        $plainToken = null;
        $desktopConfig = null;
        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $plainToken */
            $plainToken = $this->handle($message);
            $desktopConfig = $this->buildDesktopConfig($request, $plainToken);
            $this->addFlash('success', $this->translator->trans('The token has been created.'));
            $form = $this->createForm(CreateMcpToken::class, new CreateMcpToken($user));
        }

        // An admin manages the tokens of everyone, their own included.
        $isAdmin = $this->isGranted('ROLE_ADMIN');

        $response = $this->render('mcp/token_overview.html.twig', [
            'form' => $form,
            'plainToken' => $plainToken,
            'desktopConfig' => $desktopConfig,
            'applicationName' => $this->applicationName,
            'tokens' => $isAdmin
                ? $this->tokenRepository->findAllWithUser()
                : $this->tokenRepository->findForUser($user),
            'showOwner' => $isAdmin,
        ]);
        // The page can hold the plain token, so the browser must not keep it, for example for the back button.
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }

    /**
     * One entry for the "mcpServers" object in claude_desktop_config.json.
     */
    private function buildDesktopConfig(
        Request $request,
        #[\SensitiveParameter]
        string $plainToken,
    ): string {
        $name = $this->slugger->slug($this->applicationName)->lower()->toString();
        $json = json_encode(
            [
                $name => [
                    'command' => 'npx',
                    'args' => [
                        '-y',
                        'mcp-remote',
                        $request->getSchemeAndHttpHost() . $request->getBasePath() . '/_mcp',
                        '--header',
                        // No space after the colon: Claude desktop on Windows splits arguments on spaces.
                        'Authorization:Bearer ${AUTH_TOKEN}',
                    ],
                    'env' => ['AUTH_TOKEN' => $plainToken],
                ],
            ],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );

        // Drop the outer braces, so the entry can be pasted next to other servers. Then indent with 2 spaces
        // instead of the 4 of json_encode().
        $entry = (string) preg_replace('/^ {4}/m', '', trim(substr($json, 1, -1), "\n"));

        return (string) preg_replace('/^( +)\1/m', '$1', $entry);
    }
}
