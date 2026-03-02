<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Scheduler\Business\PhpScheduleReader;

use Generated\Shared\Transfer\SchedulerFilterTransfer;
use Generated\Shared\Transfer\SchedulerScheduleTransfer;
use Spryker\Zed\Scheduler\Business\PhpScheduleReader\Exception\FileIsNotAccessibleException;
use Spryker\Zed\Scheduler\Business\PhpScheduleReader\Mapper\PhpScheduleMapperInterface;
use Spryker\Zed\Scheduler\SchedulerConfig;

class PhpScheduleReader implements PhpScheduleReaderInterface
{
    /**
     * @var \Spryker\Zed\Scheduler\Business\PhpScheduleReader\Mapper\PhpScheduleMapperInterface
     */
    protected $mapper;

    /**
     * @var \Spryker\Zed\Scheduler\SchedulerConfig
     */
    protected $schedulerConfig;

    public function __construct(
        PhpScheduleMapperInterface $mapper,
        SchedulerConfig $schedulerConfig
    ) {
        $this->mapper = $mapper;
        $this->schedulerConfig = $schedulerConfig;
    }

    public function readSchedule(
        SchedulerFilterTransfer $filterTransfer,
        SchedulerScheduleTransfer $scheduleTransfer
    ): SchedulerScheduleTransfer {
        $sourceFileName = $this->schedulerConfig->getPhpSchedulerReaderPath($scheduleTransfer->getIdScheduler());

        $this->assertSourceFileName($sourceFileName);

        $jobs = [];

        include $sourceFileName;

        return $this->mapper->fromJobsArray($filterTransfer, $scheduleTransfer, $jobs);
    }

    /**
     * @param string $sourceFileName
     *
     * @throws \Spryker\Zed\Scheduler\Business\PhpScheduleReader\Exception\FileIsNotAccessibleException
     *
     * @return void
     */
    protected function assertSourceFileName(string $sourceFileName): void
    {
        if (!file_exists($sourceFileName) || !is_readable($sourceFileName)) {
            throw new FileIsNotAccessibleException(sprintf('Required file `%s` is not accessible.', $sourceFileName));
        }
    }
}
