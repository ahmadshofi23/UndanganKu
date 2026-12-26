<?php

declare(strict_types=1);

namespace App\Services\Invitation;

use App\Models\SectionVariant;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;

/**
 * Mengubah daftar section di konfigurasi tema menjadi daftar section yang
 * benar-benar bisa dirender, lengkap dengan varian dan opsi finalnya.
 */
class ThemeResolver
{
    public function __construct(
        private readonly SectionRegistry $registry,
        private readonly RequirementChecker $checker,
    ) {}

    /**
     * Mengisi $context->sections, $context->floating, dan $context->skipped.
     * Section yang tidak memenuhi syarat dilewati diam-diam, bukan error.
     */
    public function apply(RenderContext $context): void
    {
        $eventTypeKey = $context->invitation->eventType->key;
        $ordered = [];
        $floating = [];
        $skipped = [];

        foreach ($context->config['sections'] ?? [] as $definition) {
            $key = (string) ($definition['key'] ?? '');
            $variantKey = (string) ($definition['variant'] ?? '');

            if ($key === '' || $variantKey === '') {
                continue;
            }

            if (($definition['enabled'] ?? true) === false) {
                continue;
            }

            $variant = $this->registry->find($key, $variantKey);

            if ($variant === null) {
                $skipped[] = new SkippedSection($key, $variantKey, 'variant_not_found');

                continue;
            }

            if (! $variant->is_active) {
                $skipped[] = new SkippedSection($key, $variantKey, 'variant_inactive');

                continue;
            }

            $supported = $this->registry->eventTypes($variant);

            if ($supported !== null && ! in_array($eventTypeKey, $supported, strict: true)) {
                $skipped[] = new SkippedSection($key, $variantKey, 'event_type_unsupported');

                continue;
            }

            $missing = $this->checker->missing($this->registry->requirements($variant), $context);

            if ($missing !== []) {
                $skipped[] = new SkippedSection($key, $variantKey, 'missing_data', $missing);

                continue;
            }

            /*
             * Varian terdaftar tapi partial Blade-nya belum ada — mis. varian
             * baru di registry yang file-nya belum dibuat. Ini kesalahan kami,
             * bukan kesalahan data pelanggan, jadi dicatat ke log; undangan
             * yang sudah tayang tetap tampil tanpa section itu, bukan 500.
             */
            if (! View::exists($variant->viewPath())) {
                Log::warning('Partial section tidak ditemukan', [
                    'section' => $key,
                    'variant' => $variantKey,
                    'view' => $variant->viewPath(),
                ]);

                $skipped[] = new SkippedSection($key, $variantKey, 'view_missing');

                continue;
            }

            $section = new ResolvedSection(
                key: $key,
                variant: $variantKey,
                order: (int) ($definition['order'] ?? 0),
                options: $this->mergeOptions($variant, $definition),
                view: $variant->viewPath(),
                floating: $this->registry->isFloating($variant),
            );

            if ($section->floating) {
                $floating[] = $section;

                continue;
            }

            $ordered[] = $section;
        }

        usort($ordered, fn (ResolvedSection $a, ResolvedSection $b) => $a->order <=> $b->order);

        $context->sections = $ordered;
        $context->floating = $floating;
        $context->skipped = $skipped;
    }

    /**
     * Opsi tema menimpa default registry; kunci yang tidak disebut tetap
     * memakai default.
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>
     */
    private function mergeOptions(SectionVariant $variant, array $definition): array
    {
        $defaults = $variant->default_options ?? [];
        $overrides = $definition['options'] ?? [];

        if (! is_array($overrides)) {
            return $defaults;
        }

        return array_replace($defaults, $overrides);
    }
}
