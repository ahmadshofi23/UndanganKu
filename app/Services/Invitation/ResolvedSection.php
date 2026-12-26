<?php

declare(strict_types=1);

namespace App\Services\Invitation;

/**
 * Satu section yang sudah siap dirender: varian terpilih, opsi sudah digabung
 * dengan default dari registry, dan partial Blade-nya sudah diketahui.
 */
final readonly class ResolvedSection
{
    /** @param array<string, mixed> $options */
    public function __construct(
        public string $key,
        public string $variant,
        public int $order,
        public array $options,
        public string $view,
        public bool $floating,
    ) {}

    public function option(string $key, mixed $default = null): mixed
    {
        return data_get($this->options, $key, $default);
    }
}
