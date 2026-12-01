<?php

namespace Frosh\FlowBuilderInsights\FroshTools\Checker;

use Doctrine\DBAL\Connection;
use Frosh\FlowBuilderInsights\Subscriber\FlowSubscriber;
use Frosh\Tools\Components\Health\Checker\CheckerInterface;
use Frosh\Tools\Components\Health\Checker\HealthChecker\HealthCheckerInterface;
use Frosh\Tools\Components\Health\HealthCollection;
use Frosh\Tools\Components\Health\SettingsResult;

class FlowExecutionErrorChecker implements CheckerInterface, HealthCheckerInterface
{
    /** Shared with FlowExecutionErrorIntegrityChecker, so the system status can list the affected flows. */
    public const ID = 'flow-execution-failed';

    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    public function collect(HealthCollection $collection): void
    {
        $numberOfFailedFlows = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM frosh_flow_state WHERE state = :errorState;', [
            'errorState' => FlowSubscriber::FLOW_STATE_ERROR,
        ]);

        if ($numberOfFailedFlows > 0) {
            $collection->add(
                SettingsResult::warning(
                    self::ID,
                    'Some flow executions have failed',
                    (string) $numberOfFailedFlows,
                    '0'
                )
            );
        }
    }
}
