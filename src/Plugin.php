<?php

declare(strict_types=1);

namespace Mvpdoers\ComposerMonitor;

use Composer\Composer;
use Composer\EventDispatcher\EventSubscriberInterface;
use Composer\IO\IOInterface;
use Composer\Plugin\Capability\CommandProvider as CommandProviderCapability;
use Composer\Plugin\Capable;
use Composer\Plugin\PluginInterface;
use Composer\Script\Event;
use Composer\Script\ScriptEvents;
use Mvpdoers\ComposerMonitor\Command\CommandProvider;

/**
 * Po composer install i composer update wysyła do aplikacji Monitor raport o aplikacji (PHP, rozszerzenia, baza,
 * paczki). Nigdy nie przerywa instalacji.
 */
final class Plugin implements PluginInterface, EventSubscriberInterface, Capable
{
    private ?Composer $composer = null;

    private ?IOInterface $io = null;

    public function activate(Composer $composer, IOInterface $io): void
    {
        $this->composer = $composer;
        $this->io = $io;
    }

    public function deactivate(Composer $composer, IOInterface $io): void
    {
    }

    public function uninstall(Composer $composer, IOInterface $io): void
    {
    }

    /**
     * @return array<string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            ScriptEvents::POST_INSTALL_CMD => 'onPostInstall',
            ScriptEvents::POST_UPDATE_CMD => 'onPostUpdate',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getCapabilities(): array
    {
        return [CommandProviderCapability::class => CommandProvider::class];
    }

    public function onPostInstall(Event $event): void
    {
        $this->report($event, ScriptEvents::POST_INSTALL_CMD);
    }

    public function onPostUpdate(Event $event): void
    {
        $this->report($event, ScriptEvents::POST_UPDATE_CMD);
    }

    private function report(Event $event, string $trigger): void
    {
        (new Runner($event->getComposer(), $event->getIO()))->run($trigger, false);
    }
}
