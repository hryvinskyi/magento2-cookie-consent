<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

use Hryvinskyi\CookieConsent\Model\Check\Verdict\CheckVerdicts;

/**
 * Fetches each page of the run outside any lock, then keeps the findings under the run's lock
 *
 * A run that ended before the findings arrived is judged again with them, so its results include what only the
 * server can see.
 *
 * @phpstan-import-type CheckServerPage from CheckRun
 */
class InspectCheck implements InspectCheckInterface
{
    /**
     * @param CheckRunStoreInterface $runs
     * @param StorefrontInterface $storefront
     * @param StorefrontFetcherInterface $fetcher
     * @param PageMarkup $markup
     * @param CheckVerdicts $verdicts
     */
    public function __construct(
        private readonly CheckRunStoreInterface $runs,
        private readonly StorefrontInterface $storefront,
        private readonly StorefrontFetcherInterface $fetcher,
        private readonly PageMarkup $markup,
        private readonly CheckVerdicts $verdicts
    ) {
    }

    /**
     * @inheritDoc
     */
    public function inspect(int $runId): array
    {
        $run = $this->runs->find($runId);
        if ($run === null || !$this->storefront->exists($run->getStoreId())) {
            throw new CheckRefusedException(CheckRefusedException::UNKNOWN_RUN);
        }
        $pages = [];
        foreach ($run->getPages() as $path) {
            $pages[] = $this->inspected($run->getStoreId(), $path);
        }
        $this->runs->update($runId, function (CheckRun $run) use ($pages): void {
            $run->inspected($pages);
            if ($run->getStoredOutcome() !== CheckOutcome::Running) {
                $run->rejudge($this->verdicts->judge($run));
            }
        });

        return ['run_id' => $runId, 'pages' => $pages];
    }

    /**
     * What one page holds
     *
     * @param int $storeId
     * @param string $path
     * @return CheckServerPage
     */
    private function inspected(int $storeId, string $path): array
    {
        $fetched = $this->fetcher->fetch($storeId, $path);
        $facts = $this->markup->read($fetched['body']);

        return [
            'page' => $path,
            'reached' => $fetched['reached'],
            'reason' => $fetched['reason'],
            'status' => $fetched['status'],
            'redirect' => $fetched['redirect'],
            'runtime' => $facts['runtime'],
            'settings' => $facts['settings'],
            'cookies' => $fetched['cookies'],
            'scripts' => $facts['scripts'],
            'embeds' => $facts['embeds'],
        ];
    }
}
