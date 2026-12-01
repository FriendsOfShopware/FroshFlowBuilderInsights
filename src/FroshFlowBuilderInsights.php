<?php declare(strict_types=1);

namespace Frosh\FlowBuilderInsights;

use Frosh\FlowBuilderInsights\FroshTools\Checker\FlowExecutionErrorChecker;
use Frosh\FlowBuilderInsights\FroshTools\Checker\FlowExecutionErrorIntegrityChecker;
use Frosh\Tools\Components\Health\Checker\CheckerInterface;
use Frosh\Tools\Components\Health\Checker\DataIntegrityChecker\AffectedEntitiesProviderInterface;
use Shopware\Core\Framework\Plugin;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

class FroshFlowBuilderInsights extends Plugin
{
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        if (interface_exists(CheckerInterface::class)) {
            $definition = new Definition(FlowExecutionErrorChecker::class);
            $definition->setAutowired(true);
            $definition->setAutoconfigured(true);

            $container->setDefinition(FlowExecutionErrorChecker::class, $definition);
        }

        // Older FroshTools versions cannot list affected entities in the data integrity tab.
        if (interface_exists(AffectedEntitiesProviderInterface::class)) {
            $definition = new Definition(FlowExecutionErrorIntegrityChecker::class);
            $definition->setAutowired(true);
            $definition->setAutoconfigured(true);

            $container->setDefinition(FlowExecutionErrorIntegrityChecker::class, $definition);
        }
    }
}
