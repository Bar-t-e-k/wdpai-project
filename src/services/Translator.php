<?php

declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;
use InvalidArgumentException;
use OutOfBoundsException;
use RuntimeException;
use UnexpectedValueException;

final class Translator
{
    private const SUPPORTED_LOCALES = ['pl', 'en'];

    /** @var array<string, string> */
    private array $messages;

    public function __construct(private readonly string $locale)
    {
        if (!in_array($locale, self::SUPPORTED_LOCALES, true)) {
            throw new InvalidArgumentException('Unsupported application locale.');
        }

        $path = __DIR__ . '/../translations/' . $locale . '.json';
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException('Unable to read translation catalog.');
        }

        $messages = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($messages)) {
            throw new UnexpectedValueException('Translation catalog must be an object.');
        }

        foreach ($messages as $key => $message) {
            if (!is_string($key) || !is_string($message)) {
                throw new UnexpectedValueException(
                    'Translation catalog entries must map string keys to strings.',
                );
            }
        }

        $this->messages = $messages;
    }

    public function locale(): string
    {
        return $this->locale;
    }

    /** @return list<string> */
    public static function supportedLocales(): array
    {
        return self::SUPPORTED_LOCALES;
    }

    /** @param array<string, scalar> $parameters */
    public function translate(string $key, array $parameters = []): string
    {
        if (!array_key_exists($key, $this->messages)) {
            throw new OutOfBoundsException(
                sprintf('Missing translation key "%s" for locale "%s".', $key, $this->locale),
            );
        }

        $replacements = [];

        foreach ($parameters as $name => $value) {
            $replacements[':' . $name] = (string) $value;
        }

        return strtr($this->messages[$key], $replacements);
    }

    public function formatDate(DateTimeImmutable $date): string
    {
        if ($this->locale === 'en') {
            return $date->format('F j, Y');
        }

        $months = [
            1 => 'stycznia',
            2 => 'lutego',
            3 => 'marca',
            4 => 'kwietnia',
            5 => 'maja',
            6 => 'czerwca',
            7 => 'lipca',
            8 => 'sierpnia',
            9 => 'września',
            10 => 'października',
            11 => 'listopada',
            12 => 'grudnia',
        ];

        return $date->format('j') . ' ' . $months[(int) $date->format('n')]
            . ' ' . $date->format('Y');
    }

    public function formatRelativeTime(DateTimeImmutable $date): string
    {
        $minutes = max(0, intdiv(time() - $date->getTimestamp(), 60));

        if ($minutes < 1) {
            return $this->translate('time.just_now');
        }

        if ($minutes < 60) {
            return $this->translate('time.minutes_ago', ['count' => $minutes]);
        }

        $hours = intdiv($minutes, 60);
        if ($hours < 24) {
            return $this->translate('time.hours_ago', ['count' => $hours]);
        }

        return $this->formatDate($date);
    }

    public function languageUrl(string $requestUri, string $locale): string
    {
        if (!in_array($locale, self::SUPPORTED_LOCALES, true)) {
            throw new InvalidArgumentException('Unsupported application locale.');
        }

        $url = parse_url($requestUri);
        $path = is_array($url) && is_string($url['path'] ?? null)
            ? $url['path']
            : '/';

        if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//')) {
            $path = '/';
        }

        $query = [];
        if (is_array($url) && is_string($url['query'] ?? null)) {
            parse_str($url['query'], $query);
        }
        $query['lang'] = $locale;

        return $path . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }
}
