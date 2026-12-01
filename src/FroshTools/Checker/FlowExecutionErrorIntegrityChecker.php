<?php

namespace Frosh\FlowBuilderInsights\FroshTools\Checker;

use Doctrine\DBAL\Connection;
use Frosh\FlowBuilderInsights\Subscriber\FlowSubscriber;
use Frosh\Tools\Components\Health\Checker\CheckerInterface;
use Frosh\Tools\Components\Health\Checker\DataIntegrityChecker\AffectedEntities;
use Frosh\Tools\Components\Health\Checker\DataIntegrityChecker\AffectedEntitiesProviderInterface;
use Frosh\Tools\Components\Health\Checker\DataIntegrityChecker\DataIntegrityCheckerInterface;
use Frosh\Tools\Components\Health\Checker\DataIntegrityChecker\DataIntegrityCheckResult;
use Frosh\Tools\Components\Health\HealthCollection;
use Shopware\Core\Content\Flow\FlowDefinition;

/**
 * Lists the flows with failed executions that are not marked as resolved yet, each linked to its detail page
 * (tab "Data integrity" of FroshTools). Registered only when FroshTools knows affected entities.
 */
class FlowExecutionErrorIntegrityChecker implements DataIntegrityCheckerInterface, CheckerInterface, AffectedEntitiesProviderInterface
{
    private const AFFECTED_QUERY = <<<'SQL'
        SELECT DISTINCT flow_id AS id
        FROM frosh_flow_state
        WHERE state = :errorState
        SQL;

    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    public function getId(): string
    {
        return FlowExecutionErrorChecker::ID;
    }

    public function getAffectedEntity(): string
    {
        return FlowDefinition::ENTITY_NAME;
    }

    public function collect(HealthCollection $collection): void
    {
        $count = AffectedEntities::countRows($this->connection, self::AFFECTED_QUERY, self::params());

        $collection->add(DataIntegrityCheckResult::fromCount(
            FlowExecutionErrorChecker::ID,
            'Flows with failed executions',
            $count,
        ));
    }

    public function getAffectedEntities(int $limit, int $offset): AffectedEntities
    {
        return AffectedEntities::fromQuery($this->connection, FlowDefinition::ENTITY_NAME, self::AFFECTED_QUERY, self::params(), [], $limit, $offset);
    }

    /**
     * @return array<string, string>
     */
    private static function params(): array
    {
        return ['errorState' => FlowSubscriber::FLOW_STATE_ERROR];
    }
}
