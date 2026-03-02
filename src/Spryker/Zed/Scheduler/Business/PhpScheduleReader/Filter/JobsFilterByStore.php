<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Scheduler\Business\PhpScheduleReader\Filter;

use Generated\Shared\Transfer\SchedulerFilterTransfer;

class JobsFilterByStore extends AbstractJobsFilter implements ChainableJobsFilterInterface
{
    /**
     * @see \Spryker\Zed\Scheduler\Business\PhpScheduleReader\Mapper\PhpScheduleMapper::KEY_STORES
     *
     * @var string
     */
    protected const KEY_STORES = 'stores';

    public function filterJobs(SchedulerFilterTransfer $filterTransfer, array $jobs): array
    {
        $storeName = $filterTransfer->getStore();

        if (!$storeName) {
            return $this->next($filterTransfer, $jobs);
        }

        $filteredJobs = [];

        foreach ($jobs as $job) {
            $jobStores = $this->getStoreNamesFromJob($job);

            if (!$jobStores) {
                $filteredJobs[] = $job;

                continue;
            }

            if (in_array($storeName, $jobStores, true)) {
                $filteredJobs[] = $job;
            }
        }

        return $this->next($filterTransfer, $filteredJobs);
    }

    protected function getStoreNamesFromJob(array $job): array
    {
        return array_key_exists(static::KEY_STORES, $job) ? (array)$job[static::KEY_STORES] : [];
    }
}
