<?php

namespace Wexample\SymfonyWorkspace\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use Symfony\Component\Security\Core\Authorization\Voter\AuthenticatedVoter;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('wexample_symfony_workspace');

        $treeBuilder->getRootNode()
            ->children()
                ->scalarNode('arrange_role')
                    ->defaultValue(AuthenticatedVoter::IS_AUTHENTICATED)
                    ->cannotBeEmpty()
                    ->info('Role required to keep the arrangements of a workspace, shared by everyone who opens it.')
                ->end()
            ->end();

        return $treeBuilder;
    }
}
