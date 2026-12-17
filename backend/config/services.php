<?php

use App\Application\Shared\Event\DomainEventPublisherInterface;
use App\Infrastructure\Outbox\OutboxPublisher;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
            ->autowire()
            ->autoconfigure();

    $services->load('App\\', '../src/')
        ->exclude([
            '../src/Domain/',
            '../src/Kernel.php',
        ]);

    // Messenger is an Infrastructure concern. Application handlers remain plain
    // PHP classes and are wired to their bus here instead of using Symfony attributes.
    $services->load('App\\Application\\', '../src/Application/*/Command/*Handler.php')
        ->tag('messenger.message_handler', ['bus' => 'command.bus', 'method' => 'handle']);
    $services->load('App\\Application\\', '../src/Application/*/Query/*Handler.php')
        ->tag('messenger.message_handler', ['bus' => 'query.bus', 'method' => 'handle']);

    $services->alias(DomainEventPublisherInterface::class, OutboxPublisher::class);

    $container->import('services/*.php');
};
