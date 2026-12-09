<?php

declare(strict_types=1);

namespace PHPdot\Logs\Tests\Enum;

use PHPdot\Logs\Enum\SpanKind;
use PHPdot\Logs\Enum\SpanStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class EnumsTest extends TestCase
{
    // -----------------------------------------------------------------
    // SpanKind — backing values
    // -----------------------------------------------------------------

    #[Test]
    public function spanKindBackingValuesAreTheExactContractTokens(): void
    {
        self::assertSame('internal', SpanKind::INTERNAL->value);
        self::assertSame('server', SpanKind::SERVER->value);
        self::assertSame('client', SpanKind::CLIENT->value);
        self::assertSame('producer', SpanKind::PRODUCER->value);
        self::assertSame('consumer', SpanKind::CONSUMER->value);
    }

    #[Test]
    public function spanKindHasExactlyFiveCases(): void
    {
        $cases = SpanKind::cases();

        self::assertCount(5, $cases);
        self::assertSame(
            [
                SpanKind::INTERNAL,
                SpanKind::SERVER,
                SpanKind::CLIENT,
                SpanKind::PRODUCER,
                SpanKind::CONSUMER,
            ],
            $cases,
        );
    }

    #[Test]
    public function spanKindBackingValuesAreUniqueAndLowercase(): void
    {
        $values = array_map(static fn(SpanKind $k): string => $k->value, SpanKind::cases());

        self::assertSame($values, array_values(array_unique($values)));
        foreach ($values as $value) {
            self::assertSame(strtolower($value), $value);
        }
    }

    // -----------------------------------------------------------------
    // SpanKind::fromString — happy paths
    // -----------------------------------------------------------------

    /**
     * @return iterable<string, array{string, SpanKind}>
     */
    public static function spanKindExactTokens(): iterable
    {
        yield 'internal' => ['internal', SpanKind::INTERNAL];
        yield 'server' => ['server', SpanKind::SERVER];
        yield 'client' => ['client', SpanKind::CLIENT];
        yield 'producer' => ['producer', SpanKind::PRODUCER];
        yield 'consumer' => ['consumer', SpanKind::CONSUMER];
    }

    #[Test]
    #[DataProvider('spanKindExactTokens')]
    public function spanKindFromStringResolvesExactTokens(string $token, SpanKind $expected): void
    {
        self::assertSame($expected, SpanKind::fromString($token));
    }

    #[Test]
    public function spanKindFromStringMatchesTryFromForEveryCase(): void
    {
        foreach (SpanKind::cases() as $case) {
            self::assertSame($case, SpanKind::fromString($case->value));
        }
    }

    #[Test]
    public function spanKindFromStringIsCaseInsensitive(): void
    {
        self::assertSame(SpanKind::SERVER, SpanKind::fromString('SERVER'));
        self::assertSame(SpanKind::CLIENT, SpanKind::fromString('Client'));
        self::assertSame(SpanKind::PRODUCER, SpanKind::fromString('PrOdUcEr'));
        self::assertSame(SpanKind::CONSUMER, SpanKind::fromString('CONSUMER'));
        self::assertSame(SpanKind::INTERNAL, SpanKind::fromString('Internal'));
    }

    // -----------------------------------------------------------------
    // SpanKind::fromString — unknown-input fallback
    // -----------------------------------------------------------------

    #[Test]
    public function spanKindFromStringFallsBackToInternalForUnknownToken(): void
    {
        self::assertSame(SpanKind::INTERNAL, SpanKind::fromString('bogus'));
    }

    #[Test]
    public function spanKindFromStringFallsBackToInternalForEmptyString(): void
    {
        self::assertSame(SpanKind::INTERNAL, SpanKind::fromString(''));
    }

    #[Test]
    public function spanKindFromStringDoesNotTrimWhitespaceAndFallsBack(): void
    {
        // strtolower is applied, but surrounding whitespace is not trimmed,
        // so a padded token is unknown and falls back to Internal.
        self::assertSame(SpanKind::INTERNAL, SpanKind::fromString(' server'));
        self::assertSame(SpanKind::INTERNAL, SpanKind::fromString('server '));
        self::assertSame(SpanKind::INTERNAL, SpanKind::fromString("\tclient\n"));
    }

    #[Test]
    public function spanKindFromStringFallsBackForNumericAndSymbolTokens(): void
    {
        self::assertSame(SpanKind::INTERNAL, SpanKind::fromString('0'));
        self::assertSame(SpanKind::INTERNAL, SpanKind::fromString('SERVER!'));
        self::assertSame(SpanKind::INTERNAL, SpanKind::fromString('span.kind'));
    }

    #[Test]
    public function spanKindTryFromRejectsUppercaseToken(): void
    {
        // Sanity check that the tolerance lives in fromString, not in the enum
        // backing: the raw token is lowercase only.
        self::assertNull(SpanKind::tryFrom('SERVER'));
        self::assertSame(SpanKind::SERVER, SpanKind::from('server'));
    }

    // -----------------------------------------------------------------
    // SpanStatus — backing values
    // -----------------------------------------------------------------

    #[Test]
    public function spanStatusBackingValuesAreTheExactContractTokens(): void
    {
        self::assertSame('unset', SpanStatus::UNSET->value);
        self::assertSame('ok', SpanStatus::OK->value);
        self::assertSame('error', SpanStatus::ERROR->value);
    }

    #[Test]
    public function spanStatusHasExactlyThreeCases(): void
    {
        $cases = SpanStatus::cases();

        self::assertCount(3, $cases);
        self::assertSame(
            [
                SpanStatus::UNSET,
                SpanStatus::OK,
                SpanStatus::ERROR,
            ],
            $cases,
        );
    }

    #[Test]
    public function spanStatusBackingValuesAreUniqueAndLowercase(): void
    {
        $values = array_map(static fn(SpanStatus $s): string => $s->value, SpanStatus::cases());

        self::assertSame($values, array_values(array_unique($values)));
        foreach ($values as $value) {
            self::assertSame(strtolower($value), $value);
        }
    }

    // -----------------------------------------------------------------
    // SpanStatus::fromString — happy paths
    // -----------------------------------------------------------------

    /**
     * @return iterable<string, array{string, SpanStatus}>
     */
    public static function spanStatusExactTokens(): iterable
    {
        yield 'unset' => ['unset', SpanStatus::UNSET];
        yield 'ok' => ['ok', SpanStatus::OK];
        yield 'error' => ['error', SpanStatus::ERROR];
    }

    #[Test]
    #[DataProvider('spanStatusExactTokens')]
    public function spanStatusFromStringResolvesExactTokens(string $token, SpanStatus $expected): void
    {
        self::assertSame($expected, SpanStatus::fromString($token));
    }

    #[Test]
    public function spanStatusFromStringMatchesTryFromForEveryCase(): void
    {
        foreach (SpanStatus::cases() as $case) {
            self::assertSame($case, SpanStatus::fromString($case->value));
        }
    }

    #[Test]
    public function spanStatusFromStringIsCaseInsensitive(): void
    {
        self::assertSame(SpanStatus::OK, SpanStatus::fromString('OK'));
        self::assertSame(SpanStatus::ERROR, SpanStatus::fromString('ERROR'));
        self::assertSame(SpanStatus::ERROR, SpanStatus::fromString('Error'));
        self::assertSame(SpanStatus::UNSET, SpanStatus::fromString('UNSET'));
        self::assertSame(SpanStatus::OK, SpanStatus::fromString('Ok'));
    }

    // -----------------------------------------------------------------
    // SpanStatus::fromString — unknown-input fallback
    // -----------------------------------------------------------------

    #[Test]
    public function spanStatusFromStringFallsBackToUnsetForUnknownToken(): void
    {
        self::assertSame(SpanStatus::UNSET, SpanStatus::fromString('bogus'));
    }

    #[Test]
    public function spanStatusFromStringFallsBackToUnsetForEmptyString(): void
    {
        self::assertSame(SpanStatus::UNSET, SpanStatus::fromString(''));
    }

    #[Test]
    public function spanStatusFromStringDoesNotTrimWhitespaceAndFallsBack(): void
    {
        self::assertSame(SpanStatus::UNSET, SpanStatus::fromString(' ok'));
        self::assertSame(SpanStatus::UNSET, SpanStatus::fromString('ok '));
        self::assertSame(SpanStatus::UNSET, SpanStatus::fromString("\terror\n"));
    }

    #[Test]
    public function spanStatusFromStringDoesNotConfuseSuccessSynonyms(): void
    {
        // Only the exact tokens map; common synonyms are unknown and fall back.
        self::assertSame(SpanStatus::UNSET, SpanStatus::fromString('success'));
        self::assertSame(SpanStatus::UNSET, SpanStatus::fromString('failed'));
        self::assertSame(SpanStatus::UNSET, SpanStatus::fromString('failure'));
    }

    #[Test]
    public function spanStatusTryFromRejectsUppercaseToken(): void
    {
        self::assertNull(SpanStatus::tryFrom('OK'));
        self::assertSame(SpanStatus::ERROR, SpanStatus::from('error'));
    }

    // -----------------------------------------------------------------
    // Cross-cutting: the two enums are distinct, independent types
    // -----------------------------------------------------------------

    #[Test]
    public function fromStringReturnTypesAreTheCorrectEnum(): void
    {
        self::assertInstanceOf(SpanKind::class, SpanKind::fromString('whatever'));
        self::assertInstanceOf(SpanStatus::class, SpanStatus::fromString('whatever'));
    }
}
