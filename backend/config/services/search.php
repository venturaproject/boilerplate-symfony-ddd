<?php

use App\Application\Search\Query\GlobalSearchReadModelInterface;
use App\Infrastructure\Persistence\Doctrine\Search\DoctrineGlobalSearchReadModel;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return function (ContainerConfigurator $container): void {
    $container->services()->alias(GlobalSearchReadModelInterface::class, DoctrineGlobalSearchReadModel::class);
};
