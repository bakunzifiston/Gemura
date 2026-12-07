<?php

namespace Tests\Feature;

use Tests\TestCase;

/** The Gemura logo and its two colours (deep blue #024BAD, sky blue #37B5FA) are used across the whole interface. */
class BrandingTest extends TestCase
{
    public function test_the_logo_files_exist_and_are_images(): void
    {
        foreach (['gemura-logo.png', 'gemura-mark.png', 'favicon-64.png', 'apple-touch-icon.png'] as $file) {
            $this->assertNotFalse(getimagesize(public_path("images/{$file}")), $file);
        }
    }

    public function test_the_design_tokens_use_the_logo_colours(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('--color-brand-700: #024bad;', $css);
        $this->assertStringContainsString('--color-brand-400: #37b5fa;', $css);
    }

    public function test_the_logo_and_favicon_appear_on_the_sign_in_page(): void
    {
        $this->get('/login')->assertOk()->assertSee('images/gemura-logo.png', false)->assertSee('images/favicon-64.png', false)->assertSee('content="#024bad"', false);
    }

    public function test_the_application_layout_and_the_mail_use_the_logo(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));

        $this->assertStringContainsString('<x-ui.logo', $layout);
        $this->assertStringContainsString('images/favicon-64.png', $layout);
        $this->assertStringContainsString('images/gemura-logo.png', file_get_contents(resource_path('views/emails/password-reset.blade.php')));
        $this->assertStringContainsString('#024bad', file_get_contents(resource_path('views/emails/password-reset.blade.php')));
    }

    public function test_no_view_still_uses_the_old_green_identity(): void
    {
        $offenders = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if (str_ends_with($file->getFilename(), '.php') && preg_match('/emerald-(600|700|800)|#047857|#059669/', file_get_contents($file->getPathname()))) {
                $offenders[] = $file->getFilename();
            }
        }

        $this->assertSame([], $offenders);
    }
}
