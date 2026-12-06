<?php

namespace Tests\Feature\Farm;

use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

/**
 * Gate G5 (automated part): structural accessibility of every generated page.
 * Visual/responsive review needs a real browser and is recorded separately in the gate ledger.
 */
class AccessibilityStructureTest extends TestCase
{
    use BuildsFarmData;
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function accountSlugs(): array
    {
        return array_combine(self::ACCOUNT_SLUGS, array_map(fn ($s) => [$s], self::ACCOUNT_SLUGS));
    }

    private function dom(string $html): DOMXPath
    {
        $doc = new DOMDocument;
        @$doc->loadHTML('<?xml encoding="utf-8"?>'.$html);

        return new DOMXPath($doc);
    }

    #[DataProvider('accountSlugs')]
    public function test_pages_have_labelled_controls_landmarks_and_a_single_heading(string $slug): void
    {
        $account = $this->makeAccount();
        $user = $this->farmManager($account);
        $w = $this->createWorld($user, $account);
        $this->inAccount($user, $account);

        foreach (["/{$slug}", "/{$slug}/create", "/{$slug}/{$w[$slug]}", "/{$slug}/{$w[$slug]}/edit"] as $url) {
            $x = $this->dom($this->get($url)->assertOk()->getContent());

            $this->assertSame('en', $x->evaluate('string(//html/@lang)'), $url);
            $this->assertGreaterThan(0, $x->query('//a[@href="#main"]')->length, "{$url}: skip link");
            $this->assertSame(1, $x->query('//main[@id="main"]')->length, "{$url}: main landmark");
            $this->assertSame(1, $x->query('//main//h1')->length, "{$url}: exactly one h1");
            $this->assertGreaterThan(0, $x->query('//nav[@aria-label]')->length, "{$url}: labelled navigation");

            foreach ($x->query('//main//input[not(@type="hidden") and not(@type="checkbox")] | //main//select | //main//textarea') as $control) {
                $id = $control->getAttribute('id');
                $this->assertNotSame('', $id, "{$url}: control without id (name={$control->getAttribute('name')})");
                $this->assertGreaterThan(0, $x->query("//label[@for='{$id}']")->length, "{$url}: control #{$id} has no label");
            }

            foreach ($x->query('//button') as $button) {
                $name = trim($button->textContent).$button->getAttribute('aria-label');
                $this->assertNotSame('', $name, "{$url}: button without an accessible name");
            }
        }
    }

    public function test_form_errors_are_announced_and_linked_to_their_fields(): void
    {
        $account = $this->makeAccount();
        $this->inAccount($this->farmManager($account), $account);

        $html = $this->from('/farms/create')->followingRedirects()->post('/farms', [])->getContent();
        $x = $this->dom($html);

        $this->assertGreaterThan(0, $x->query('//*[@role="alert"]')->length);
        $this->assertSame('true', $x->evaluate('string(//input[@id="field-name"]/@aria-invalid)'));
        $this->assertSame('field-name-error', $x->evaluate('string(//input[@id="field-name"]/@aria-describedby)'));
        $this->assertSame(1, $x->query('//*[@id="field-name-error"]')->length);
    }

    public function test_the_menu_controls_expose_state_to_assistive_technology(): void
    {
        $account = $this->makeAccount();
        $x = $this->dom($this->inAccount($this->farmManager($account), $account)->get('/')->getContent());

        $this->assertGreaterThan(0, $x->query('//aside[@aria-label]')->length);
        $this->assertGreaterThan(0, $x->query('//a[@aria-current="page"]')->length, 'current page is marked');
        $this->assertGreaterThan(0, $x->query('//button[@aria-expanded]')->length);
    }
}
