<?php

declare(strict_types=1);

/**
 * NullWriter accepts a record with a numeric key, outside its declared shape, without throwing.
 *
 * @author Omar Hamdan <omar@phpdot.com>
 * @license MIT
 */

namespace PHPdot\Logs\Tests;

use PHPdot\Logs\NullWriter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class NullWriterRecordShapeGuardTest extends TestCase
{
    #[Test]
    public function writeAcceptsANumericKeyWithoutThrowing(): void
    {
        $this->expectNotToPerformAssertions();

        $writer = new NullWriter();

        try {
            $writer->write([
                'type' => 'log',
                0 => 'numeric-key',
            ]);
        } catch (\Throwable $e) {
            self::fail('write(numeric key) must never throw: ' . $e->getMessage());
        }
    }
}
