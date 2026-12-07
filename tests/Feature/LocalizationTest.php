<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Tests\TestCase;

/**
 * Kinyarwanda must stay in step with English: same keys, same placeholders.
 */
class LocalizationTest extends TestCase
{
    /** @return list<string> */
    private function files(): array
    {
        return array_map(fn ($f) => basename($f, '.php'), glob(lang_path('en/*.php')));
    }

    public function test_every_english_language_file_has_a_kinyarwanda_counterpart(): void
    {
        foreach ($this->files() as $file) {
            $this->assertFileExists(lang_path("rw/{$file}.php"));
        }

        $this->assertEqualsCanonicalizing(
            $this->files(),
            array_map(fn ($f) => basename($f, '.php'), glob(lang_path('rw/*.php'))),
        );
    }

    public function test_every_english_key_is_translated_with_identical_placeholders(): void
    {
        $problems = [];

        foreach ($this->files() as $file) {
            $en = Arr::dot(require lang_path("en/{$file}.php"));
            $rw = Arr::dot(require lang_path("rw/{$file}.php"));

            foreach ($en as $key => $text) {
                if (! array_key_exists($key, $rw) || trim((string) $rw[$key]) === '') {
                    $problems[] = "{$file}.{$key} missing";

                    continue;
                }

                if ($this->placeholders($text) !== $this->placeholders($rw[$key])) {
                    $problems[] = "{$file}.{$key} placeholders differ";
                }
            }

            foreach (array_diff(array_keys($rw), array_keys($en)) as $extra) {
                $problems[] = "{$file}.{$extra} has no English source";
            }
        }

        $this->assertSame([], $problems);
    }

    public function test_validation_messages_render_in_kinyarwanda_with_translated_attribute_names(): void
    {
        app()->setLocale('rw');

        $validator = validator(['login' => ''], ['login' => 'required']);

        $this->assertSame(
            'Umwanya wa nimero ya telefoni cyangwa imeyili urakenewe.',
            $validator->errors()->first('login'),
        );

        $min = validator(['password' => 'abc'], ['password' => 'min:8']);
        $this->assertStringContainsString('nibura inyuguti 8', $min->errors()->first('password'));
    }

    public function test_login_validation_errors_are_shown_in_the_selected_language(): void
    {
        $this->get('/locale/rw');

        $this->post('/login', ['login' => '', 'password' => ''])
            ->assertSessionHasErrors(['login' => 'Umwanya wa nimero ya telefoni cyangwa imeyili urakenewe.']);

        $this->get('/locale/en');
        $this->post('/login', ['login' => '', 'password' => ''])
            ->assertSessionHasErrors(['login' => 'The phone number or e-mail field is required.']);
    }

    /** @return list<string> */
    private function placeholders(string $text): array
    {
        preg_match_all('/:[a-z_]+/i', $text, $m);
        $found = array_values(array_unique($m[0]));
        sort($found);

        return $found;
    }

    public function test_views_have_no_hardcoded_accessible_names(): void
    {
        $offenders = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if (str_ends_with($file->getFilename(), '.blade.php') && preg_match('/(?<![:\w-])aria-label="[A-Za-z]/', file_get_contents($file->getPathname()))) {
                $offenders[] = $file->getFilename();
            }
        }

        $this->assertSame([], $offenders, 'aria-label values must come from the language files.');
    }

    public function test_every_literal_translation_key_used_in_views_and_code_exists_in_both_languages(): void
    {
        $missing = [];

        foreach ([resource_path('views'), app_path()] as $root) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root)) as $file) {
                if (! preg_match('/\.php$/', $file->getFilename())) {
                    continue;
                }

                preg_match_all("/(?<![\\w>])(?:__|trans|@lang)\\(\\s*'([a-z_]+(?:\\.[a-z_0-9\\-]+)+)'/", file_get_contents($file->getPathname()), $m);

                foreach (array_unique($m[1]) as $key) {
                    if (str_ends_with($key, '_') || str_ends_with($key, '.')) {
                        continue; // a prefix that is completed at run time
                    }

                    foreach (['en', 'rw'] as $locale) {
                        if (! trans()->hasForLocale($key, $locale)) {
                            $missing[] = "{$locale}: {$key}";
                        }
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($missing)), 'Translation keys used in code that do not exist.');
    }
}
