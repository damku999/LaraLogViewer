<?php

declare(strict_types=1);

namespace Webmonks\LaraLogViewer\Tests\Tables;

use Webmonks\LaraLogViewer\Contracts\Table as TableContract;
use Webmonks\LaraLogViewer\Tables\StatsTable;
use Webmonks\LaraLogViewer\Tests\TestCase;

/**
 * Class     StatsTableTest
 *
 * @author   ARCANEDEV <webmonks.in@gmail.com>
 */
class StatsTableTest extends TestCase
{
    /* -----------------------------------------------------------------
     |  Properties
     | -----------------------------------------------------------------
     */

    /** @var  Webmonks\LaraLogViewer\Tables\StatsTable */
    private $table;

    /** @var array */
    private $rawData;

    /* -----------------------------------------------------------------
     |  Main Methods
     | -----------------------------------------------------------------
     */

    protected function setUp(): void
    {
        parent::setUp();

        $this->table = new StatsTable(
            $this->rawData = $this->getLogViewerInstance()->stats(),
            $this->getLogLevelsInstance()
        );
    }

    protected function tearDown(): void
    {
        unset($this->table);

        parent::tearDown();
    }

    /* -----------------------------------------------------------------
     |  Tests
     | -----------------------------------------------------------------
     */

    public function test_it_can_be_instantiated(): void
    {
        static::assertInstanceOf(StatsTable::class, $this->table);
    }

    public function test_it_can_make_instance(): void
    {
        $this->table = StatsTable::make(
            $this->getLogViewerInstance()->stats(),
            $this->getLogLevelsInstance()
        );

        static::assertTable($this->table);
    }

    public function test_it_can_get_header(): void
    {
        static::assertTableHeader($this->table);
    }

    public function test_it_can_get_rows(): void
    {
        static::assertTableRows($this->table);
    }

    public function test_it_can_get_footer(): void
    {
        static::assertTableFooter($this->table);
    }

    public function test_it_can_get_raw_data(): void
    {
        static::assertEquals(
            $this->rawData,
            $this->table->data()
        );
    }

    public function test_it_can_get_totals(): void
    {
        $totals = $this->table->totals();

        static::assertInstanceOf(\Illuminate\Support\Collection::class, $totals);
    }

    public function test_it_can_get_json_data_for_chart(): void
    {
        $json = $this->table->totalsJson();

        static::assertJson($json);
    }

    public function test_it_can_get_stats_table_via_log_viewer(): void
    {
        /** @var  Webmonks\LaraLogViewer\Contracts\LaraLogViewer  $logViewer */
        $logViewer = $this->app->make(\Webmonks\LaraLogViewer\Contracts\LaraLogViewer::class);

        static::assertTable($logViewer->statsTable());
    }

    public function test_it_can_get_stats_table_via_log_factory(): void
    {
        /** @var  Webmonks\LaraLogViewer\Contracts\Utilities\Factory  $logFactory */
        $logFactory = $this->app->make(\Webmonks\LaraLogViewer\Contracts\Utilities\Factory::class);

        static::assertTable($logFactory->statsTable());
    }

    /* -----------------------------------------------------------------
     |  Custom Assertions
     | -----------------------------------------------------------------
     */

    /**
     * Assert table instance.
     *
     * @param  Webmonks\LaraLogViewer\Contracts\Table  $table
     */
    protected static function assertTable(TableContract $table): void
    {
        static::assertTableHeader($table);
        static::assertTableRows($table);
        static::assertTableFooter($table);
    }

    /**
     * Assert table header.
     *
     * @param  Webmonks\LaraLogViewer\Contracts\Table  $table
     */
    protected static function assertTableHeader(TableContract $table): void
    {
        $header = $table->header();

        static::assertCount(10, $header);
        // TODO: Add more assertions to check the content
    }

    /**
     * Assert table rows.
     *
     * @param  Webmonks\LaraLogViewer\Contracts\Table  $table
     */
    protected static function assertTableRows(TableContract $table): void
    {
        foreach ($table->rows() as $date => $row) {
            static::assertDate($date);
            static::assertCount(10, $row);

            foreach ($row as $key => $value) {
                switch ($key) {
                    case 'date':
                        static::assertDate($value);
                        break;

                    case 'all':
                        static::assertEquals(8, $value);
                        break;

                    default:
                        static::assertEquals(1, $value);
                        break;
                }
            }
        }
    }

    /**
     * Assert table footer.
     *
     * @param  Webmonks\LaraLogViewer\Contracts\Table  $table
     */
    protected static function assertTableFooter(TableContract $table): void
    {
        foreach ($table->footer() as $key => $value) {
            static::assertEquals($key === 'all' ? 16 : 2, $value);
        }
    }

    /* -----------------------------------------------------------------
     |  Other Methods
     | -----------------------------------------------------------------
     */

    /**
     * Get the LogViewer instance.
     *
     * @return Webmonks\LaraLogViewer\Contracts\LaraLogViewer
     */
    protected function getLogViewerInstance()
    {
        return $this->app->make(\Webmonks\LaraLogViewer\Contracts\LaraLogViewer::class);
    }

    /**
     * Get the LogLevels instance.
     *
     * @return Webmonks\LaraLogViewer\Contracts\Utilities\LogLevels
     */
    protected function getLogLevelsInstance()
    {
        return $this->app->make(\Webmonks\LaraLogViewer\Contracts\Utilities\LogLevels::class);
    }
}
