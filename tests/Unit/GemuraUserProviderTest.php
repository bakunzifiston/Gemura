<?php

namespace Tests\Unit;

use App\Auth\GemuraUserProvider;
use PHPUnit\Framework\TestCase;

class GemuraUserProviderTest extends TestCase
{
    public function test_phone_candidates_cover_local_and_international_forms(): void
    {
        $this->assertEqualsCanonicalizing(
            ['250788123456', '788123456', '0788123456', '+250788123456'],
            GemuraUserProvider::phoneCandidates('+250 788-123-456'),
        );
        $this->assertContains('250788123456', GemuraUserProvider::phoneCandidates('0788123456'));
        $this->assertContains('250788123456', GemuraUserProvider::phoneCandidates('788123456'));
        $this->assertSame([], GemuraUserProvider::phoneCandidates('12'));
        $this->assertSame([], GemuraUserProvider::phoneCandidates('abc'));
    }

    public function test_legacy_bcrypt_prefixes_are_normalised_without_changing_the_rest(): void
    {
        $this->assertSame('$2y$10$abcdef', GemuraUserProvider::normaliseBcrypt('$2b$10$abcdef'));
        $this->assertSame('$2y$10$abcdef', GemuraUserProvider::normaliseBcrypt('$2a$10$abcdef'));
        $this->assertSame('$2y$10$abcdef', GemuraUserProvider::normaliseBcrypt('$2y$10$abcdef'));
        $this->assertSame('$argon2id$v=19$x', GemuraUserProvider::normaliseBcrypt('$argon2id$v=19$x'));
    }
}
