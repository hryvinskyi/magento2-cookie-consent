<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Console\Command;

use Hryvinskyi\CookieConsent\Api\Data\AdvisingReportInterface;
use Hryvinskyi\CookieConsent\Api\ObservationAdvisingInterface;
use Hryvinskyi\CookieConsent\Model\Config\SuggestionSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Config\SuggestionSettingsRange;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `cookie-consent:advise` — one advising run now, within the configured bounds or the ones given
 *
 * Prints how many observations were looked at, how many suggestions were stored, how many trackers were declared
 * without a person and why the run stopped. A run
 * that finds another one busy is not an error. Exits non-zero only for an option outside its bounds.
 */
class AdviseCommand extends Command
{
    public const COMMAND_NAME = 'cookie-consent:advise';

    /** How many observations to look at, at most */
    public const OPTION_LIMIT = 'limit';

    /** How many seconds advisors may be asked for */
    public const OPTION_SECONDS = 'seconds';

    /**
     * Each option to the setting whose bounds it shares
     */
    private const BOUNDS = [
        self::OPTION_LIMIT => SuggestionSettingsRange::RUN_LIMIT,
        self::OPTION_SECONDS => SuggestionSettingsRange::RUN_SECONDS,
    ];

    /**
     * @param ObservationAdvisingInterface $advising
     * @param SuggestionSettingsInterface $settings
     * @param SuggestionSettingsRange $range
     */
    public function __construct(
        private readonly ObservationAdvisingInterface $advising,
        private readonly SuggestionSettingsInterface $settings,
        private readonly SuggestionSettingsRange $range
    ) {
        parent::__construct();
    }

    /**
     * @inheritDoc
     */
    protected function configure(): void
    {
        $this->setName(self::COMMAND_NAME)
            ->setDescription((string) __('Ask the advisors about the waiting observed storage names now'))
            ->addOption(
                self::OPTION_LIMIT,
                null,
                InputOption::VALUE_REQUIRED,
                (string) __(
                    'How many observations to look at, at most, from %1 to %2; the configured run limit when omitted',
                    $this->range->minimum(SuggestionSettingsRange::RUN_LIMIT),
                    $this->range->maximum(SuggestionSettingsRange::RUN_LIMIT)
                )
            )
            ->addOption(
                self::OPTION_SECONDS,
                null,
                InputOption::VALUE_REQUIRED,
                (string) __(
                    'How many seconds advisors may be asked for, from %1 to %2; the configured run time when omitted',
                    $this->range->minimum(SuggestionSettingsRange::RUN_SECONDS),
                    $this->range->maximum(SuggestionSettingsRange::RUN_SECONDS)
                )
            );

        parent::configure();
    }

    /**
     * @inheritDoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = $this->option($input, self::OPTION_LIMIT, $this->settings->getRunLimit());
        $seconds = $this->option($input, self::OPTION_SECONDS, $this->settings->getRunSeconds());
        if ($limit === null || $seconds === null) {
            $option = $limit === null ? self::OPTION_LIMIT : self::OPTION_SECONDS;
            $output->writeln(sprintf('<error>%s</error>', OutputFormatter::escape((string) __(
                'The --%1 option must be a whole number from %2 to %3.',
                $option,
                $this->range->minimum(self::BOUNDS[$option]),
                $this->range->maximum(self::BOUNDS[$option])
            ))));

            return Command::FAILURE;
        }

        $report = $this->advising->adviseWaiting($limit, $seconds);
        $output->writeln(OutputFormatter::escape((string) __(
            'Observations looked at: %1. Suggestions stored: %2.',
            $report->getObservations(),
            $report->getSuggestions()
        )));
        $output->writeln(OutputFormatter::escape((string) __(
            'Trackers declared automatically: %1.',
            $report->getDeclared()
        )));
        $output->writeln(OutputFormatter::escape($this->stoppedBy($report->getStoppedBy())));

        return Command::SUCCESS;
    }

    /**
     * The sentence that says why a run stopped
     *
     * @param string $reason one of the AdvisingReportInterface::STOPPED_* reasons
     * @return string
     */
    private function stoppedBy(string $reason): string
    {
        $sentences = [
            AdvisingReportInterface::STOPPED_DONE => __('Nothing more is due.'),
            AdvisingReportInterface::STOPPED_LIMIT => __('Stopped at the observation limit.'),
            AdvisingReportInterface::STOPPED_TIME => __('Stopped when the time was up.'),
            AdvisingReportInterface::STOPPED_BUSY => __('Another advising run is in progress; nothing was asked.'),
        ];

        return (string) ($sentences[$reason] ?? $reason);
    }

    /**
     * The option's whole number within the bounds of its setting; the default when it is not given
     *
     * @param InputInterface $input
     * @param string $option
     * @param int $default
     * @return int|null null when it is given and outside its bounds
     */
    private function option(InputInterface $input, string $option, int $default): ?int
    {
        $value = $input->getOption($option);
        if ($value === null) {
            return $default;
        }

        return $this->range->value(self::BOUNDS[$option], $value);
    }
}
