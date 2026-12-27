<?php

declare(strict_types=1);

namespace Webmonks\LaraLogViewer\Commands;

/**
 * Class     ClearCommand
 *
 * @author   Darshan Baraiya <webmonks.in@gmail.com>
 */
class ClearCommand extends Command
{
    /* -----------------------------------------------------------------
     |  Properties
     | -----------------------------------------------------------------
     */

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'laravel-log-viewer:clear
        {--days= : Delete only the files older than this number of days}
        {--force : Do not ask first}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear all generated log files';

    /* -----------------------------------------------------------------
     |  Main Methods
     | -----------------------------------------------------------------
     */

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $days = $this->option('days');

        if ($days !== null && ! ctype_digit((string) $days)) {
            $this->error('--days must be a whole number.');

            return 1;
        }

        $question = $days === null
            ? 'This will delete all the log files, Do you wish to continue?'
            : "This will delete the log files older than {$days} days, Do you wish to continue?";

        if ( ! $this->option('force') && ! $this->confirm($question)) {
            return 0;
        }

        if ($days === null) {
            $this->logViewer->clear();
            $this->info('Successfully cleared the logs!');

            return 0;
        }

        $before = now()->subDays((int) $days)->format('Y-m-d');
        $old    = array_filter($this->logViewer->dates(), static function ($date) use ($before) {
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date) && $date < $before;
        });

        foreach ($old as $date) {
            $this->logViewer->delete($date);
        }

        $this->info(count($old).' log file(s) deleted.');

        return 0;
    }
}
