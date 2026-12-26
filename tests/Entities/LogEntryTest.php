<?php

declare(strict_types=1);

namespace Webmonks\LaraLogViewer\Tests\Entities;

use Webmonks\LaraLogViewer\Entities\LogEntry;
use Webmonks\LaraLogViewer\Tests\TestCase;

/**
 * Class     LogEntryTest
 *
 * @author   ARCANEDEV <webmonks.in@gmail.com>
 */
class LogEntryTest extends TestCase
{
    /* -----------------------------------------------------------------
     |  Properties
     | -----------------------------------------------------------------
     */

    /** @var  Webmonks\LaraLogViewer\Entities\LogEntry */
    private $entry;

    /* -----------------------------------------------------------------
     |  Main Methods
     | -----------------------------------------------------------------
     */

    protected function setUp(): void
    {
        parent::setUp();

        $this->entry = $this->getRandomLogEntry('2015-01-01');
    }

    protected function tearDown(): void
    {
        unset($this->entry);

        parent::tearDown();
    }

    /* -----------------------------------------------------------------
     |  Tests
     | -----------------------------------------------------------------
     */

    public function test_it_can_be_instantiated(): void
    {
        static::assertInstanceOf(LogEntry::class, $this->entry);
        static::assertLogEntry('2015-01-01', $this->entry);
        static::assertFalse($this->entry->hasContext());
    }

    public function test_it_can_convert_to_json(): void
    {
        static::assertJsonObject($this->entry);
    }

    public function test_it_can_check_if_same_level(): void
    {
        $level = $this->entry->level;

        static::assertTrue($this->entry->isSameLevel($level));
    }

    public function test_it_can_get_stack(): void
    {
        static::assertNotSame($this->entry->stack, $this->entry->stack());
    }

    public function test_it_can_extract_context(): void
    {
        $entry = new LogEntry(
            'SUCCESS',
            '[2020-01-09 10:27:00] production.SUCCESS: New user registered {"id":1,"name":"John DOE"}'
        );

        static::assertTrue($entry->hasContext());
        static::assertSame('New user registered', $entry->header);

        $expected = ['id' => 1, 'name' => 'John DOE'];

        static::assertEquals($expected, $entry->context);
        static::assertSame(
            json_encode($expected, JSON_PRETTY_PRINT),
            $entry->context()
        );
    }
}
