<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Security\LegalInformation;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/legal', name: 'legal_')]
final class LegalController extends AbstractController
{
    public function __construct(
        private readonly LegalInformation $legalInfo,
    ) {
    }

    #[Route('/imprint', name: 'imprint')]
    public function imprint(): Response
    {
        return $this->render('legal/imprint.html.twig', array_merge(
            $this->getUserData(),
            [
                'legal' => $this->legalInfo,
                'isConfigured' => $this->legalInfo->isConfigured(),
            ],
        ));
    }

    #[Route('/privacy', name: 'privacy')]
    public function privacy(): Response
    {
        return $this->render('legal/privacy.html.twig', $this->getUserData());
    }

    #[Route('/terms', name: 'terms')]
    public function terms(): Response
    {
        return $this->render('legal/terms.html.twig', $this->getUserData());
    }

    /**
     * @return array<string, mixed>
     */
    private function getUserData(): array
    {
        $data = [];

        $user = $this->getUser();
        if ($user instanceof User) {
            $data['profile_picture'] = $user->getProfilePictureMedium();
        }

        return $data;
    }
}
