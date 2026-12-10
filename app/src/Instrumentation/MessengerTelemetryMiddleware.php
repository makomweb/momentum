<?php

declare(strict_types=1);

namespace App\Instrumentation;

use OpenTelemetry\API\Globals;
use OpenTelemetry\API\Trace\SpanInterface;
use OpenTelemetry\API\Trace\SpanKind;
use OpenTelemetry\API\Trace\StatusCode;
use OpenTelemetry\API\Trace\TracerProviderInterface;
use OpenTelemetry\Context\ContextInterface;
use OpenTelemetry\SDK\Trace\TracerProviderInterface as SdkTracerProviderInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;

final readonly class MessengerTelemetryMiddleware implements MiddlewareInterface
{
    public function __construct(
        private TracerProviderInterface $tracerProvider,
    ) {
    }

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $receivedStamp = $envelope->last(ReceivedStamp::class);

        if (null === $receivedStamp) {
            return $this->traceSend($envelope, $stack);
        }

        return $this->traceProcessing($envelope, $stack, $receivedStamp->getTransportName());
    }

    private function traceSend(Envelope $envelope, StackInterface $stack): Envelope
    {
        $span = $this->startSpan(
            sprintf('send %s', $this->messageName($envelope)),
            SpanKind::KIND_PRODUCER,
            null,
            [
                'messaging.operation.type' => 'publish',
                'messaging.system' => 'symfony_messenger',
                'messaging.message.type' => $envelope->getMessage()::class,
            ],
        );
        $scope = $span->activate();

        try {
            $carrier = [];
            Globals::propagator()->inject($carrier);
            assert(is_array($carrier));
            /** @var array<string, string> $traceCarrier */
            $traceCarrier = [];
            foreach ($carrier as $key => $value) {
                if (is_string($key) && is_string($value)) {
                    $traceCarrier[$key] = $value;
                }
            }

            return $stack->next()->handle($envelope->with(new TraceContextStamp($traceCarrier)), $stack);
        } catch (\Throwable $exception) {
            $span->recordException($exception);
            $span->setStatus(StatusCode::STATUS_ERROR, $exception->getMessage());

            throw $exception;
        } finally {
            $scope->detach();
            $span->end();
        }
    }

    private function traceProcessing(Envelope $envelope, StackInterface $stack, string $transport): Envelope
    {
        $traceContext = $envelope->last(TraceContextStamp::class);
        $parent = null !== $traceContext
            ? Globals::propagator()->extract($traceContext->carrier)
            : null;
        $span = $this->startSpan(
            sprintf('process %s', $this->messageName($envelope)),
            SpanKind::KIND_CONSUMER,
            $parent,
            [
                'messaging.operation.type' => 'process',
                'messaging.system' => 'symfony_messenger',
                'messaging.destination.name' => $transport,
                'messaging.message.type' => $envelope->getMessage()::class,
            ],
        );
        $scope = $span->activate();

        try {
            return $stack->next()->handle($envelope, $stack);
        } catch (\Throwable $exception) {
            $span->recordException($exception);
            $span->setStatus(StatusCode::STATUS_ERROR, $exception->getMessage());

            throw $exception;
        } finally {
            $scope->detach();
            $span->end();
            if ($this->tracerProvider instanceof SdkTracerProviderInterface && !$this->tracerProvider->forceFlush()) {
                error_log('OpenTelemetry worker trace flush failed.');
            }
        }
    }

    /**
     * @param non-empty-string                                                            $name
     * @param SpanKind::KIND_*                                                            $kind
     * @param array<non-empty-string, bool|int|float|string|array<array-key, mixed>|null> $attributes
     */
    private function startSpan(
        string $name,
        int $kind,
        ?ContextInterface $parent,
        array $attributes,
    ): SpanInterface {
        $builder = $this->tracerProvider
            ->getTracer('momentum.messenger')
            ->spanBuilder($name)
            ->setSpanKind($kind)
            ->setAttributes($attributes);

        if (null !== $parent) {
            $builder->setParent($parent);
        }

        return $builder->startSpan();
    }

    private function messageName(Envelope $envelope): string
    {
        return (new \ReflectionClass($envelope->getMessage()))->getShortName();
    }
}
