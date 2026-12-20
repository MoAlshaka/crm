<?php

namespace Tests\Feature;

use App\Enums\ChannelStatus;
use App\Enums\ConversationStatus;
use App\Enums\MessageStatus;
use App\Enums\OrderStatus;
use Tests\TestCase;

/**
 * A raw key printed on a page is a visible bug (e.g. "crm.inbox.crm_empty"),
 * so every key the app uses must resolve in both languages.
 */
class TranslationCoverageTest extends TestCase
{
    /** @return array<int, string> */
    protected function staticKeys(): array
    {
        $keys = [];

        foreach ([resource_path('views'), app_path()] as $root) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root));

            foreach ($files as $file) {
                if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.php')) {
                    continue;
                }

                preg_match_all("/__\\(\\s*'(crm\\.[A-Za-z0-9_.]+)'/", file_get_contents($file->getPathname()), $matches);

                foreach ($matches[1] as $key) {
                    if (str_ends_with($key, '.')) {
                        continue;
                    }

                    $keys[$key] = true;
                }
            }
        }

        return array_keys($keys);
    }

    /** @return array<int, string> */
    protected function dynamicKeys(): array
    {
        $keys = [];

        foreach (OrderStatus::cases() as $status) {
            $keys[] = 'crm.orders.statuses.'.$status->value;
        }

        foreach (MessageStatus::cases() as $status) {
            $keys[] = 'crm.inbox.message_statuses.'.$status->value;
        }

        foreach (ConversationStatus::cases() as $status) {
            $keys[] = 'crm.inbox.statuses.'.$status->value;
        }

        foreach (ChannelStatus::cases() as $status) {
            $keys[] = 'crm.whatsapp.statuses.'.$status->value;
        }

        foreach (['manual', 'whatsapp', 'api'] as $source) {
            $keys[] = 'crm.orders.sources.'.$source;
        }

        foreach (['created', 'updated', 'deleted'] as $event) {
            $keys[] = 'crm.audit_events.'.$event;
        }

        return $keys;
    }

    public function test_every_static_key_resolves_in_both_languages(): void
    {
        $keys = $this->staticKeys();

        $this->assertGreaterThan(300, count($keys), 'The key scan found too few keys to be meaningful.');

        foreach (['ar', 'en'] as $locale) {
            foreach ($keys as $key) {
                $this->assertNotSame(
                    $key,
                    __($key, [], $locale),
                    "Missing {$locale} translation for {$key}"
                );
            }
        }
    }

    public function test_every_dynamic_key_resolves_in_both_languages(): void
    {
        foreach (['ar', 'en'] as $locale) {
            foreach ($this->dynamicKeys() as $key) {
                $this->assertNotSame($key, __($key, [], $locale), "Missing {$locale} translation for {$key}");
            }
        }
    }

    public function test_the_arabic_and_english_files_hold_the_same_keys(): void
    {
        $ar = $this->flatten(require lang_path('ar/crm.php'));
        $en = $this->flatten(require lang_path('en/crm.php'));

        $this->assertSame([], array_values(array_diff(array_keys($ar), array_keys($en))), 'Keys missing from the English file.');
        $this->assertSame([], array_values(array_diff(array_keys($en), array_keys($ar))), 'Keys missing from the Arabic file.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function flatten(array $array, string $prefix = ''): array
    {
        $flat = [];

        foreach ($array as $key => $value) {
            $full = $prefix === '' ? $key : $prefix.'.'.$key;

            if (is_array($value)) {
                $flat = array_merge($flat, $this->flatten($value, $full));

                continue;
            }

            $flat[$full] = $value;
        }

        return $flat;
    }
}
