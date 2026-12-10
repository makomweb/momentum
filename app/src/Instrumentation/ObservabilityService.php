<?php

declare(strict_types=1);

namespace App\Instrumentation;

use OpenTelemetry\API\Globals;
use OpenTelemetry\API\Logs\LoggerProviderInterface as ApiLoggerProviderInterface;
use OpenTelemetry\API\Metrics\HistogramInterface;
use OpenTelemetry\API\Metrics\MeterProviderInterface;
use OpenTelemetry\API\Trace\SpanInterface;
use OpenTelemetry\API\Trace\SpanKind;
use OpenTelemetry\API\Trace\StatusCode;
use OpenTelemetry\API\Trace\TracerInterface;
use OpenTelemetry\API\Trace\TracerProviderInterface;
use OpenTelemetry\SDK\Logs\LoggerProviderInterface as SdkLoggerProviderInterface;
use OpenTelemetry\SDK\Metrics\MeterProviderInterface as SdkMeterProviderInterface;
use OpenTelemetry\SDK\Trace\TracerProviderInterface as SdkTracerProviderInterface;
use OpenTelemetry\SemConv\Metrics\HttpMetrics;
use OpenTelemetry\SemConv\TraceAttributes;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;

final class ObservabilityService
{
    private readonly TracerInterface $tracer;
    private readonly HistogramInterface $requestDuration;

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly TracerProviderInterface $tracerProvider,
        private readonly MeterProviderInterface $meterProvider,
        private readonly ApiLoggerProviderInterface $loggerProvider,
    ) {
        $this->tracer = $tracerProvider->getTracer('momentum');
        $this->requestDuration = $meterProvider
            ->getMeter('momentum')
            ->createHistogram(
                HttpMetrics::HTTP_SERVER_REQUEST_DURATION,
                's',
                'Duration of HTTP server requests',
            );
    }

    public function startRequest(Request $request): SpanInterface
    {
        $method = $request->getMethod();
        $path = $request->getPathInfo();

        return $this->tracer
            ->spanBuilder(sprintf('%s %s', $method, $path))
            ->setParent(Globals::propagator()->extract($request->headers->all()))
            ->setSpanKind(SpanKind::KIND_SERVER)
            ->setAttribute(TraceAttributes::HTTP_REQUEST_METHOD, $method)
            ->setAttribute(TraceAttributes::URL_PATH, $path)
            ->startSpan();
    }

    public function finishRequest(SpanInterface $span, Request $request, int $statusCode, float $duration): void
    {
        $method = $request->getMethod();
        $route = $request->attributes->get('_route');
        $attributes = [
            TraceAttributes::HTTP_REQUEST_METHOD => $method,
            TraceAttributes::HTTP_RESPONSE_STATUS_CODE => $statusCode,
        ];

        if (is_string($route) && '' !== $route) {
            $attributes[TraceAttributes::HTTP_ROUTE] = $route;
            $span->updateName(sprintf('%s %s', $method, $route));
        }

        $span->setAttributes($attributes);
        if ($statusCode >= 500) {
            $span->setStatus(StatusCode::STATUS_ERROR);
        }

        $this->requestDuration->record($duration, $attributes);
    }

    /**
     * @param array<string, bool|int|float|string|array<array-key, mixed>|null> $attributes
     * @param \Closure(): void                                                  $callback
     */
    public function runInSpan(string $name, array $attributes, \Closure $callback): void
    {
        if ('' === $name) {
            throw new \InvalidArgumentException('Span name must not be empty.');
        }

        $span = $this->tracer
            ->spanBuilder($name)
            ->setSpanKind(SpanKind::KIND_INTERNAL)
            ->setAttributes($attributes)
            ->startSpan();
        $scope = $span->activate();

        try {
            $callback();
        } catch (\Throwable $exception) {
            $span->recordException($exception);
            $span->setStatus(StatusCode::STATUS_ERROR, $exception->getMessage());

            throw $exception;
        } finally {
            $scope->detach();
            $span->end();
        }
    }

    /** @param array<non-empty-string, bool|int|float|string> $attributes */
    public function recordMetric(string $name, float|int $value, array $attributes = []): void
    {
        if ('' === $name) {
            throw new \InvalidArgumentException('Metric name must not be empty.');
        }

        $this->meterProvider
            ->getMeter('momentum')
            ->createCounter($name)
            ->add($value, $attributes);
    }

    /** @param array<string, mixed> $context */
    public function logEvent(string $eventName, array $context = []): void
    {
        $this->logger->info($eventName, $context);
    }

    public function flush(): void
    {
        if ($this->tracerProvider instanceof SdkTracerProviderInterface && !$this->tracerProvider->forceFlush()) {
            throw new \RuntimeException('OpenTelemetry trace flush failed.');
        }
        if ($this->meterProvider instanceof SdkMeterProviderInterface && !$this->meterProvider->forceFlush()) {
            throw new \RuntimeException('OpenTelemetry metric flush failed.');
        }
        if ($this->loggerProvider instanceof SdkLoggerProviderInterface && !$this->loggerProvider->forceFlush()) {
            throw new \RuntimeException('OpenTelemetry log flush failed.');
        }
    }
}
