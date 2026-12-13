<?php

declare(strict_types=1);

/**
 * Null Writer
 *
 * The no-op writer: every record is discarded. The tracer and the kernel fall
 * back to it when no `WriterInterface` is bound, so the engine runs end-to-end
 * with zero configuration and zero output — "tracing on, output off" — and a
 * package can depend on the tracer without any backend installed. A backend
 * (tracelog) owns the `WriterInterface` binding.
 *
 * @author Omar Hamdan <omar@phpdot.com>
 * @license MIT
 */

namespace PHPdot\Logs;

use PHPdot\Container\Attribute\Singleton;
use PHPdot\Contracts\Logs\WriterInterface;

#[Singleton]
final class NullWriter implements WriterInterface
{
    /**
     * Discard the record.
     *
     * @param array<string, mixed> $record The enriched log or span record.
     *
     * @return void
     */
    public function write(array $record): void {}
}
