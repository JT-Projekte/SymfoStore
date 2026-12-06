<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared;

use App\Shared\Infrastructure\Logging\IpAnonymizingProcessor;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\TestCase;

final class IpAnonymizingProcessorTest extends TestCase
{
    public function testIpAddressesAreShortened(): void
    {
        $record = new LogRecord(new \DateTimeImmutable(), 'app', Level::Warning, 'Login failed from 203.0.113.42', [
            'client' => '2001:db8:85a3:8d3:1319:8a2e:370:7348',
            'nested' => ['ip' => '198.51.100.7'],
            'version' => '1.2.3',
            'count' => 3,
        ]);

        $result = (new IpAnonymizingProcessor())($record);

        self::assertSame('Login failed from 203.0.113.0', $result->message);
        self::assertSame('2001:db8:85a3::', $result->context['client']);
        self::assertSame('198.51.100.0', $result->context['nested']['ip']);
        self::assertSame('1.2.3', $result->context['version'], 'version strings are not IPs');
        self::assertSame(3, $result->context['count']);
    }
}
