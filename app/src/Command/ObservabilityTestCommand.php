<?php

declare(strict_types=1);

namespace App\Command;

use App\Instrumentation\ObservabilityService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'observability:test',
    description: 'Send test traces, logs, and metrics to Grafana',
)]
final class ObservabilityTestCommand extends Command
{
    public function __construct(
        private readonly ObservabilityService $observability,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->section('Testing OpenTelemetry integration');

        $this->observability->runInSpan(
            'observability.test',
            ['command' => 'observability:test'],
            function (): void {
                $this->observability->logEvent('observability.test', [
                    'command' => 'observability:test',
                    'success' => true,
                ]);
                $this->observability->recordMetric('momentum.observability.test', 1, [
                    'command' => 'observability:test',
                ]);
            },
        );
        $this->observability->flush();

        $io->success('Telemetry sent. Open http://localhost:3000 to inspect traces, logs, and metrics.');

        return Command::SUCCESS;
    }
}
