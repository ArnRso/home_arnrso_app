<?php

declare(strict_types=1);

namespace App\Model;

/**
 * A calendar week, from Monday to Sunday.
 */
final readonly class Week
{
    private function __construct(
        public \DateTimeImmutable $start
    ) {
    }

    public static function containing(\DateTimeImmutable $date): self
    {
        return new self($date->setTime(0, 0)->modify('monday this week'));
    }

    public static function fromDateString(?string $date, \DateTimeImmutable $fallback): self
    {
        $parsed = $date === null ? false : \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return self::containing($parsed === false ? $fallback : $parsed);
    }

    public function end(): \DateTimeImmutable
    {
        return $this->start->modify('+6 days');
    }

    /**
     * @return list<\DateTimeImmutable>
     */
    public function days(): array
    {
        return array_map(
            fn (int $offset): \DateTimeImmutable => $this->start->modify(sprintf('+%d days', $offset)),
            range(0, 6)
        );
    }

    public function previous(): self
    {
        return new self($this->start->modify('-7 days'));
    }

    public function next(): self
    {
        return new self($this->start->modify('+7 days'));
    }
}
