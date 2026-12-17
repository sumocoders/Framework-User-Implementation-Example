<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class RootController extends AbstractController
{
    /**
     * @param array<string> $locales
     */
    public function __invoke(
        Request $request,
        #[Autowire('%locales%')]
        array $locales,
    ): Response {
        return $this->redirectToRoute(
            'home',
            ['_locale' => $request->getPreferredLanguage($locales)],
        );
    }
}
