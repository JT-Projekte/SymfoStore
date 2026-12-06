<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Logging;

use Monolog\Attribute\AsMonologProcessor;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

/**
 * Shortens IP addresses in log messages and context (IPv4: last octet, IPv6: last
 * 80 bits) – log files then hold no personal data in that form (GDPR art. 5(1)(c)).
 */
#[AsMonologProcessor]
final class IpAnonymizingProcessor implements ProcessorInterface
{
    private const string IPV4 = '/\b(\d{1,3}\.\d{1,3}\.\d{1,3})\.\d{1,3}\b/';
    private const string IPV6 = '/\b((?:[0-9a-f]{1,4}:){2}[0-9a-f]{1,4}):(?:[0-9a-f]{0,4}:){1,5}[0-9a-f]{0,4}\b/i';

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(
            message: self::anonymize($record->message),
            context: self::walk($record->context),
            extra: self::walk($record->extra),
        );
    }

    public static function anonymize(string $value): string
    {
        $value = (string) preg_replace(self::IPV4, '$1.0', $value);

        return (string) preg_replace(self::IPV6, '$1::', $value);
    }

    /**
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    private static function walk(array $data, int $depth = 0): array
    {
        foreach ($data as $key => $value) {
            if (\is_string($value)) {
                $data[$key] = self::anonymize($value);
            } elseif (\is_array($value) && $depth < 5) {
                $data[$key] = self::walk($value, $depth + 1);
            }
        }

        return $data;
    }
}
