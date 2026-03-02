<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Scheduler\Business\Command;

use Exception;
use Generated\Shared\Transfer\SchedulerFilterTransfer;
use Generated\Shared\Transfer\SchedulerResponseCollectionTransfer;
use Generated\Shared\Transfer\SchedulerResponseTransfer;
use Generated\Shared\Transfer\SchedulerScheduleTransfer;
use Generator;
use Spryker\Zed\Scheduler\Business\Command\Filter\SchedulerFilterInterface;
use Spryker\Zed\Scheduler\Dependency\Facade\SchedulerToGracefulRunnerFacadeInterface;
use Spryker\Zed\SchedulerExtension\Dependency\Plugin\SchedulerAdapterPluginInterface;
use Throwable;

abstract class AbstractSchedulerCommand implements SchedulerCommandInterface
{
    /**
     * @var array<\Spryker\Zed\SchedulerExtension\Dependency\Plugin\ScheduleReaderPluginInterface>
     */
    protected $schedulerReaderPlugins;

    /**
     * @var \Spryker\Zed\Scheduler\Business\Command\Filter\SchedulerFilterInterface
     */
    protected $schedulerFilter;

    /**
     * @var \Spryker\Zed\Scheduler\Dependency\Facade\SchedulerToGracefulRunnerFacadeInterface
     */
    protected $gracefulFacade;

    /**
     * @param array<\Spryker\Zed\SchedulerExtension\Dependency\Plugin\ScheduleReaderPluginInterface> $schedulerReaderPlugins
     * @param \Spryker\Zed\Scheduler\Business\Command\Filter\SchedulerFilterInterface $schedulerFilter
     * @param \Spryker\Zed\Scheduler\Dependency\Facade\SchedulerToGracefulRunnerFacadeInterface $gracefulFacade
     */
    public function __construct(
        array $schedulerReaderPlugins,
        SchedulerFilterInterface $schedulerFilter,
        SchedulerToGracefulRunnerFacadeInterface $gracefulFacade
    ) {
        $this->schedulerReaderPlugins = $schedulerReaderPlugins;
        $this->schedulerFilter = $schedulerFilter;
        $this->gracefulFacade = $gracefulFacade;
    }

    public function execute(SchedulerFilterTransfer $filterTransfer): SchedulerResponseCollectionTransfer
    {
        $schedulerGenerator = $this->createSchedulerGenerator($filterTransfer);

        $this->gracefulFacade->run($schedulerGenerator, Exception::class);

        return $schedulerGenerator->getReturn();
    }

    /**
     * @param \Generated\Shared\Transfer\SchedulerFilterTransfer $filterTransfer
     *
     * @return \Generator<\Generated\Shared\Transfer\SchedulerResponseCollectionTransfer|null>
     */
    protected function createSchedulerGenerator(
        SchedulerFilterTransfer $filterTransfer
    ): Generator {
        $responseCollectionTransfer = $this->createSchedulerResponseCollectionTransfer();
        $schedulerAdapters = $this->schedulerFilter->getFilteredSchedulerAdapters($filterTransfer);

        try {
            foreach ($schedulerAdapters as $idScheduler => $schedulerAdapterPlugin) {
                yield;

                $scheduleTransfer = $this->executeScheduleReaderPlugins($idScheduler, $filterTransfer);
                $responseTransfer = $this->executeCommand($schedulerAdapterPlugin, $scheduleTransfer);

                $responseCollectionTransfer->addResponse($responseTransfer);
            }
        } catch (Throwable $throwable) {
            $responseCollectionTransfer->addResponse(
                (new SchedulerResponseTransfer())
                    ->setStatus(false)
                    ->setMessage($throwable->getMessage()),
            );
        }

        return $responseCollectionTransfer;
    }

    abstract protected function executeCommand(
        SchedulerAdapterPluginInterface $schedulerAdapterPlugin,
        SchedulerScheduleTransfer $scheduleTransfer
    ): SchedulerResponseTransfer;

    protected function executeScheduleReaderPlugins(
        string $idScheduler,
        SchedulerFilterTransfer $filterTransfer
    ): SchedulerScheduleTransfer {
        $scheduleTransfer = (new SchedulerScheduleTransfer())
            ->setIdScheduler($idScheduler);

        foreach ($this->schedulerReaderPlugins as $schedulerReaderPlugin) {
            $scheduleTransfer = $schedulerReaderPlugin->readSchedule($filterTransfer, $scheduleTransfer);
        }

        return $scheduleTransfer;
    }

    protected function createSchedulerResponseCollectionTransfer(): SchedulerResponseCollectionTransfer
    {
        return new SchedulerResponseCollectionTransfer();
    }
}
