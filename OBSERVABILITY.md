# Observability

The PHP backend proof of concept uses OpenTelemetry (OTLP) for all three signals:

```text
Symfony / PHP
    |
    | OTLP/HTTP
    v
OpenTelemetry Collector
    |
    +--> Prometheus (Metrics)
    +--> Tempo (Traces)
    +--> Loki (Logs)
    |
    v
Grafana (UI)
```

The collector and all three storage backends run together in the official, self-hosted `grafana/otel-lgtm` container. This keeps the Compose stack minimal for this proof of concept. The bundle is intended for development, demonstration, and test environments; production HA deployments should run the backend components separately.

Only PHP application telemetry is collected. The database, Redis, containers, and infrastructure are intentionally not instrumented.

## Start

```bash
make init-env # on first setup
make up
```

Grafana is available at http://localhost:3000. The default local credentials are `admin` / `admin` and can be overridden with `GRAFANA_ADMIN_USER` and `GRAFANA_ADMIN_PASSWORD` in the root `.env` file.

Verify the proof of concept with:

```bash
docker compose exec app bin/console observability:test
```

The command creates:

- an `observability.test` trace
- an `observability.test` log entry, including trace correlation
- the `momentum.observability.test` counter

## Verify in Grafana

1. Open **Explore → Loki** and search the logs for `observability.test`.
2. Open **Explore → Tempo** and search for service `momentum` or trace `observability.test`.
3. Open **Explore → Prometheus** and inspect the `momentum_observability_test_total` metric.

The Prometheus, Tempo, and Loki data sources are provisioned by the image.

The **Momentum Observability** dashboard is provisioned from `grafana/provisioning/dashboards/momentum/observability.json`. It appears in the **Momentum** folder in Grafana and is loaded automatically when the observability container starts. Make changes in the repository and restart `otel-collector` to apply them.

## Application instrumentation

`App\Instrumentation\ObservabilityService` is the small PHP API for:

- `runInSpan()` for related operations
- `recordMetric()` for counters
- `logEvent()` for structured logs

`RequestTelemetrySubscriber` automatically instruments Symfony main requests. Each request creates a server span and the `http.server.request.duration` histogram. Incoming W3C trace headers (`traceparent`, `tracestate`, and `baggage`) are propagated. Logs emitted during an active request receive its trace and span IDs.

`MessengerTelemetryMiddleware` creates a producer span in the web process and a consumer span in the worker for asynchronous messages. The W3C trace context is transported as a Messenger stamp, linking `POST /sync`, `send SyncActivitiesMessage`, and `process SyncActivitiesMessage` into a single trace.

All regular Monolog entries at `info` level and above are exported through the official OpenTelemetry Monolog handler. Symfony event, Doctrine, and deprecation channels are excluded.

## Configuration

The PHP services only read standard variables such as `OTEL_EXPORTER_OTLP_ENDPOINT`, `OTEL_SERVICE_NAME`, and `OTEL_*_EXPORTER`. The backend can therefore be replaced without changing PHP code.

PHP exports metrics with delta temporality because web and CLI invocations are short-lived. `otel-collector-config.yaml` converts these deltas into cumulative Prometheus time series in the long-running collector. Queries such as `rate()` and `increase()` therefore work across multiple PHP processes.

Grafana, Prometheus, Loki, and Tempo data is stored in the `grafana_data` Compose volume. Reset all local observability data with:

```bash
docker compose down -v
```
