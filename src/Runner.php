<?php

declare(strict_types=1);

namespace Mvpdoers\ComposerMonitor;

use Composer\Composer;
use Composer\IO\IOInterface;

/**
 * Zbiera dane o aplikacji i wysyła raport. Z hooków (post-install-cmd, post-update-cmd) nigdy nie przerywa
 * instalacji: każdy błąd kończy się ostrzeżeniem. Ręczne `composer monitor:report` zwraca kod błędu.
 */
final class Runner
{
    public function __construct(
        private readonly Composer $composer,
        private readonly IOInterface $io,
    ) {
    }

    /**
     * @return bool czy raport wysłano (albo świadomie pominięto)
     */
    public function run(string $trigger, bool $manual): bool
    {
        try {
            $env = Environment::load((string) getcwd(), getenv());
            if (!$env->flag('MVPDOERS_MONITOR_ENABLED', true)) {
                $this->note('Monitor: wyłączony (MVPDOERS_MONITOR_ENABLED=0).');

                return true;
            }

            $url = $env->get('MVPDOERS_MONITOR_REPORT_URL') ?? $this->extraUrl();
            $token = $env->get('MVPDOERS_MONITOR_TOKEN');
            if (null === $url || null === $token) {
                // Na maszynie programisty bez konfiguracji nie hałasujemy; ręczne wywołanie mówi, czego brakuje
                $message = 'Monitor: pominięto raport, brak MVPDOERS_MONITOR_REPORT_URL i MVPDOERS_MONITOR_TOKEN.';
                if ($manual) {
                    $this->io->writeError('<warning>' . $message . '</warning>');

                    return false;
                }
                $this->note($message);

                return true;
            }

            $result = Reporter::send($url, $token, $this->report($trigger, $env));
            if ($result['ok']) {
                $this->io->writeError('<info>Monitor:</info> ' . $result['message']);
            } else {
                $this->io->writeError('<warning>Monitor: ' . $result['message'] . '</warning>');
            }

            return $result['ok'];
        } catch (\Throwable $e) {
            $this->io->writeError('<warning>Monitor: nie udało się przygotować raportu (' . $e->getMessage() . ').</warning>');

            return false;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function report(string $trigger, Environment $env): array
    {
        $extensions = [];
        foreach (get_loaded_extensions() as $extension) {
            $version = phpversion($extension);
            $extensions[strtolower($extension)] = false === $version ? null : $version;
        }

        $root = $this->composer->getPackage();

        return ReportBuilder::build(
            $trigger,
            new \DateTimeImmutable(),
            Composer::getVersion(),
            \PHP_VERSION,
            \PHP_SAPI,
            \PHP_OS_FAMILY,
            $extensions,
            DatabaseProbe::detect($env),
            $root->getName(),
            str_ends_with($root->getPrettyVersion(), "+no-version-set") ? null : $root->getPrettyVersion(),
            $this->packages(),
        );
    }

    /**
     * @return list<array{name: string, version: string|null, dev: bool}>
     */
    private function packages(): array
    {
        $dev = [];
        $locker = $this->composer->getLocker();
        if ($locker->isLocked()) {
            $lock = $locker->getLockData();
            foreach ($lock['packages-dev'] ?? [] as $package) {
                if (isset($package['name']) && \is_string($package['name'])) {
                    $dev[strtolower($package['name'])] = true;
                }
            }
        }

        $packages = [];
        foreach ($this->composer->getRepositoryManager()->getLocalRepository()->getCanonicalPackages() as $package) {
            $name = strtolower($package->getName());
            $packages[] = ['name' => $name, 'version' => $package->getPrettyVersion(), 'dev' => isset($dev[$name])];
        }

        return $packages;
    }

    private function extraUrl(): ?string
    {
        $extra = $this->composer->getPackage()->getExtra();
        $url = $extra['mvpdoers-monitor']['url'] ?? null;

        return \is_string($url) && '' !== trim($url) ? trim($url) : null;
    }

    private function note(string $message): void
    {
        if ($this->io->isVerbose()) {
            $this->io->writeError($message);
        }
    }
}
