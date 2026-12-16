<?php

declare(strict_types=1);

namespace Mvpdoers\ComposerMonitor\Command;

use Composer\Command\BaseCommand;
use Mvpdoers\ComposerMonitor\Runner;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * composer monitor:report: ręczne wysłanie raportu (np. z crona na serwerze, gdzie widać prawdziwe PHP i bazę).
 */
final class ReportCommand extends BaseCommand
{
    protected function configure(): void
    {
        $this
            ->setName('monitor:report')
            ->setDescription('Wysyła do aplikacji Monitor raport o PHP, rozszerzeniach, bazie danych i paczkach.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $ok = (new Runner($this->requireComposer(), $this->getIO()))->run('manual', true);

        return $ok ? 0 : 1;
    }
}
