<?php

declare(strict_types=1);

namespace App\Services\Dns;

/** Resolver palsu untuk test; tidak pernah menyentuh jaringan. */
class FakeDnsLookup extends DnsLookup
{
    /** @var array<string, list<string>> */
    private array $records = [];

    /** @param list<string>|string $values */
    public function set(string $name, array|string $values): self
    {
        $this->records[mb_strtolower($name)] = is_array($values) ? $values : [$values];

        return $this;
    }

    /** @return list<string> */
    public function txt(string $name): array
    {
        return $this->records[mb_strtolower($name)] ?? [];
    }
}
