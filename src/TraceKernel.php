<?php

declare(strict_types=1);

/**
 * Trace Kernel
 *
 * The request-boundary hook the server/composition root calls — once, before any
 * package runs — to give the whole request a single trace identity. It mints (or
 * continues, from an inbound W3C `traceparent`) the root span and activates it in
 * the {@see ScopeManager}, so every later `tracer->span()`/log inherits the same
 * trace id. At the end of the request it drains the scope, ending any span left
 * open. This is bootstrap-facing — packages use {@see \PHPdot\Contracts\Logs\TracerInterface},
 * not this.
 *
 * A `#[Singleton]`: it depends only on the singleton {@see ScopeManagerInterface}
 * + {@see WriterInterface}, and the per-coroutine root it activates lives in the
 * scope's per-coroutine storage — so concurrent requests never share a root.
 *
 * @author Omar Hamdan <omar@phpdot.com>
 * @license MIT
 */

namespace PHPdot\Logs;

use PHPdot\Container\Attribute\Binds;
use PHPdot\Container\Attribute\Singleton;
use PHPdot\Contracts\Logs\ScopeManagerInterface;
use PHPdot\Contracts\Logs\SpanInterface;
use PHPdot\Contracts\Logs\TraceKernelInterface;
use PHPdot\Contracts\Logs\WriterInterface;
use PHPdot\Logs\Enum\SpanKind;
use PHPdot\Logs\Enum\SpanStatus;
use PHPdot\Logs\Exception\InvalidIdentifierException;
use PHPdot\Logs\Trace\SpanContext;

#[Singleton]
#[Binds(TraceKernelInterface::class)]
final class TraceKernel implements TraceKernelInterface
{
    /**
     * Create the kernel owning the trace lifecycle for one execution.
     *
     * @param ScopeManagerInterface $scope The per-coroutine active-span stack.
     * @param WriterInterface $writer The configured backend the root span exports to (NullWriter when none is bound).
     */
    public function __construct(
        private readonly ScopeManagerInterface $scope,
        private readonly WriterInterface $writer = new NullWriter(),
    ) {}

    /**
     * Open the request's root span and make it the active span.
     *
     * When an inbound W3C `traceparent` is supplied and valid, the root continues
     * that distributed trace (same trace id, the remote span as its parent);
     * otherwise a fresh trace is minted. A malformed inbound header never throws —
     * it falls back to a fresh root so a bad upstream cannot break the request.
     *
     * @param string $name The root span name — the unit of work (e.g. 'GET /users',
     *                     a CLI command, a queue job). Required: the kernel is
     *                     transport-agnostic and never guesses it.
     * @param string|null $traceparent The inbound `traceparent` header, if any.
     * @param string|null $tracestate The inbound `tracestate` header, if any.
     *
     * @return SpanInterface The active root span.
     */
    public function startRequest(
        string $name,
        null|string $traceparent = null,
        null|string $tracestate = null,
    ): SpanInterface {
        $span = new CoreSpan(
            $this->rootContext($traceparent, $tracestate),
            $name,
            SpanKind::SERVER,
            $this->writer,
            $this->scope,
        );

        $this->scope->activate($span);

        return $span;
    }

    /**
     * Close the request: end every span still open (innermost first), freeing the
     * scope. Safe to call once per request in a `finally`.
     *
     * @return void
     */
    public function endRequest(): void
    {
        $this->scope->close();
    }

    /**
     * Run an entire request inside the root span — the one call a server makes.
     *
     * Seeds the trace (continuing an inbound `traceparent`), runs $work, and ALWAYS
     * ends the request on the way out. Callers never close() manually. The root
     * span carries the request's outcome: 'ok' on a clean return, 'error' when
     * $work throws (the innermost open span is marked too, so a leaked child
     * records where the failure happened). An explicit setStatus() by $work is
     * never overwritten — the engine only stamps spans still 'unset'.
     *
     * @template T
     *
     * @param string $name The root span name — the unit of work (route, command, job). Required.
     * @param callable(): T $work The request body; its return value is returned.
     * @param string|null $traceparent The inbound `traceparent` header, if any.
     * @param string|null $tracestate The inbound `tracestate` header, if any.
     *
     * @return T
     */
    public function handle(
        string $name,
        callable $work,
        null|string $traceparent = null,
        null|string $tracestate = null,
    ): mixed {
        $span = $this->startRequest($name, $traceparent, $tracestate);

        try {
            $result = $work();

            if ($span->status() === SpanStatus::UNSET->value) {
                $span->setStatus(SpanStatus::OK->value);
            }

            return $result;
        } catch (\Throwable $error) {
            $this->scope->current()?->setStatus(SpanStatus::ERROR->value, $error->getMessage());

            if ($span->status() === SpanStatus::UNSET->value) {
                $span->setStatus(SpanStatus::ERROR->value, $error->getMessage());
            }

            throw $error;
        } finally {
            $this->endRequest();
        }
    }

    /**
     * Decide the root context: continue a valid inbound trace, else mint a
     * fresh one. A malformed upstream header never breaks the request — it
     * falls back to a fresh root.
     *
     * @param string|null $traceparent The inbound `traceparent` header.
     * @param string|null $tracestate The inbound `tracestate` header.
     *
     * @return SpanContext The root span context.
     */
    private function rootContext(null|string $traceparent, null|string $tracestate): SpanContext
    {
        if ($traceparent !== null && $traceparent !== '') {
            try {
                return SpanContext::childOf(SpanContext::fromTraceparent($traceparent, $tracestate));
            } catch (InvalidIdentifierException) {
            }
        }

        return SpanContext::root();
    }
}
