<?php

namespace Tests\Unit\Domain\Subscription\Service;

use App\Domain\Subscription\Service\ConfirmTokenGenerator;
use PHPUnit\Framework\TestCase;

class ConfirmTokenGeneratorTest extends TestCase
{
    private ConfirmTokenGenerator $generator;

    protected function setUp(): void
    {
        $this->generator = new ConfirmTokenGenerator();
    }

    public function testGenerateMultipleTimesReturnsUniqueValues(): void
    {
        $tokens = [];

        for ($i = 0; $i < 100; $i++) {
            $tokens[] = $this->generator->generate();
        }

        $uniqueTokens = array_unique($tokens);

        $this->assertCount(100, $uniqueTokens, 'All generated tokens should be unique');
    }
}
