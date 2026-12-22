<?php

declare(strict_types=1);

namespace App\Controller\Mcp;

use App\Entity\Mcp\McpToken;
use App\Message\Mcp\RevokeMcpToken;
use App\Security\Mcp\McpTokenVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/user/mcp-tokens/{token}/revoke', name: 'user_mcp_token_revoke', methods: ['POST'])]
#[IsGranted('ROLE_USER')]
final class RevokeTokenController extends AbstractController
{
    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly TranslatorInterface $translator,
        private readonly MessageBusInterface $messageBus,
    ) {
    }

    public function __invoke(
        Request $request,
        #[\SensitiveParameter]
        McpToken $token,
    ): Response {
        $this->denyAccessUnlessGranted(McpTokenVoter::REVOKE, $token);

        // The empty form only checks the CSRF token.
        $form = $this->formFactory->createNamed('revoke_mcp_token', options: [
            'csrf_token_id' => 'revoke_mcp_token',
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->messageBus->dispatch(new RevokeMcpToken((int) $token->getId()));

            $this->addFlash('success', $this->translator->trans('Token successfully revoked.'));
        }

        return $this->redirectToRoute('user_mcp_tokens');
    }
}
