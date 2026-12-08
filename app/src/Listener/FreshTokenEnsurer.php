<?php

declare(strict_types=1);

namespace App\Listener;

use App\Entity\User;
use App\Strava\API\Client;
use App\Strava\API\MissingTokenException;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Security\Core\Authentication\Token\RememberMeToken;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface;

#[AsEventListener(event: 'kernel.request', priority: 15)]
final class FreshTokenEnsurer
{
    public function __construct(
        private TokenStorageInterface $tokenStorage,
        private Client $client,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $token = $this->tokenStorage->getToken();
        $request = $event->getRequest();
        $route = $request->attributes->get('_route') ?? 'unknown';

        if (!self::isFullyAuthenticated($request, $token)) {
            if ($token instanceof RememberMeToken) {
                assert($token->getUser() instanceof UserInterface);
                $this->logger->debug(
                    '🔄 RememberMeToken detected, attempting token refresh',
                    ['route' => $route, 'user' => $token->getUser()->getUserIdentifier()]
                );
                $this->handleRememberMeToken($event, $token);
            } else {
                $this->logger->debug(
                    '👤 No authentication or full auth detected',
                    ['route' => $route, 'hasToken' => null !== $token]
                );
            }
        } else {
            $this->logger->debug(
                '✅ User fully authenticated, no refresh needed',
                ['route' => $route]
            );
        }
    }

    private function handleRememberMeToken(RequestEvent $event, RememberMeToken $token): void
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            $this->logger->warning('⚠️ User is not a Momentum User instance');

            return;
        }

        $stravaId = $user->getStravaId();
        $startTime = microtime(true);

        try {
            $this->logger->info(
                '🔑 Attempting to refresh Strava token for RememberMe user',
                ['stravaId' => $stravaId]
            );

            $refreshedToken = $this->client->refreshTokenFor($stravaId);

            $duration = (microtime(true) - $startTime) * 1000;

            $this->logger->info(
                sprintf(
                    '✅ Successfully refreshed Strava token (%.2f ms)',
                    $duration
                ),
                [
                    'stravaId' => $stravaId,
                    'expiresAt' => $refreshedToken->expiresAt,
                    'durationMs' => round($duration, 2),
                ]
            );

            // Redirect to activities to complete the flow
            $event->setResponse(
                new RedirectResponse(
                    $event->getRequest()->getBasePath().'/activities'
                )
            );
        } catch (MissingTokenException $e) {
            $this->logger->warning(
                '⚠️ Strava token missing for RememberMe user - re-authentication needed',
                ['stravaId' => $stravaId, 'exception' => $e->getMessage()]
            );

            $event->setResponse(
                new RedirectResponse(
                    $event->getRequest()->getBasePath().'/login?reason=token_expired'
                )
            );
        } catch (HttpExceptionInterface $e) {
            $statusCode = $e->getResponse()->getStatusCode();
            $this->logger->error(
                sprintf('❌ HTTP %d error during token refresh for Strava ID %s', $statusCode, $stravaId),
                [
                    'stravaId' => $stravaId,
                    'statusCode' => $statusCode,
                    'url' => $e->getResponse()->getInfo('url') ?? 'unknown',
                ]
            );

            $event->setResponse(
                new RedirectResponse(
                    $event->getRequest()->getBasePath().'/login?reason=strava_error'
                )
            );
        } catch (\Throwable $e) {
            $this->logger->error(
                sprintf('💥 Unexpected error during token refresh: %s', $e->getMessage()),
                [
                    'stravaId' => $stravaId,
                    'exception' => get_class($e),
                ]
            );

            $event->setResponse(
                new RedirectResponse(
                    $event->getRequest()->getBasePath().'/login?reason=error'
                )
            );
        }
    }

    private static function isFullyAuthenticated(Request $request, ?TokenInterface $token): bool
    {
        return $request->hasSession() && $token instanceof TokenInterface
            ? in_array('IS_AUTHENTICATED_FULLY', $token->getRoleNames(), strict: true)
            : false;
    }
}
