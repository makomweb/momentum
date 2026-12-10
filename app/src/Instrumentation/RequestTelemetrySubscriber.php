<?php

declare(strict_types=1);

namespace App\Instrumentation;

use OpenTelemetry\API\Trace\SpanInterface;
use OpenTelemetry\Context\ScopeInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class RequestTelemetrySubscriber implements EventSubscriberInterface
{
    /** @var \WeakMap<Request, array{span: SpanInterface, scope: ScopeInterface, startedAt: int}> */
    private \WeakMap $requests;

    public function __construct(
        private readonly ObservabilityService $observability,
    ) {
        /** @var \WeakMap<Request, array{span: SpanInterface, scope: ScopeInterface, startedAt: int}> $requests */
        $requests = new \WeakMap();
        $this->requests = $requests;
    }

    /** @return array<string, list<int|string>|string> */
    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 1024],
            KernelEvents::EXCEPTION => 'onKernelException',
            KernelEvents::RESPONSE => ['onKernelResponse', -1024],
            KernelEvents::TERMINATE => 'onKernelTerminate',
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $span = $this->observability->startRequest($event->getRequest());
        /** @var array{span: SpanInterface, scope: ScopeInterface, startedAt: int} $state */
        $state = [
            'span' => $span,
            'scope' => $span->activate(),
            'startedAt' => hrtime(true),
        ];
        $this->requests[$event->getRequest()] = $state;
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $state = $this->requests[$event->getRequest()] ?? null;
        if (null !== $state) {
            $state['span']->recordException($event->getThrowable());
        }
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $state = $this->requests[$request] ?? null;
        if (null === $state) {
            return;
        }

        try {
            $this->observability->finishRequest(
                $state['span'],
                $request,
                $event->getResponse()->getStatusCode(),
                (hrtime(true) - $state['startedAt']) / 1_000_000_000,
            );
        } finally {
            $state['scope']->detach();
            $state['span']->end();
            unset($this->requests[$request]);
        }
    }

    public function onKernelTerminate(TerminateEvent $event): void
    {
        if ($event->isMainRequest()) {
            $this->observability->flush();
        }
    }
}
