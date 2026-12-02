<?php

namespace Tests\Unit;

use App\Services\TimezoneResolver;
use PHPUnit\Framework\TestCase;

class TimezoneResolverTest extends TestCase
{
    public function test_resolves_common_and_split_states(): void
    {
        $z = new TimezoneResolver;

        $this->assertSame('America/New_York', $z->resolve('NC'));
        $this->assertSame('America/Chicago', $z->resolve('TX', -96.8));
        $this->assertSame('America/Denver', $z->resolve('TX', -106.4)); // El Paso
        $this->assertSame('America/Phoenix', $z->resolve('AZ'));
        $this->assertSame('America/New_York', $z->resolve('TN', county: 'Knox County'));
        $this->assertSame('America/Chicago', $z->resolve('TN', county: 'Davidson'));
        $this->assertSame('America/Chicago', $z->resolve('FL', -85.66)); // Panama City
        $this->assertSame('America/New_York', $z->resolve('FL', -84.28)); // Tallahassee
        $this->assertSame('America/Chicago', $z->resolve('IN', county: 'Lake'));
        $this->assertSame('America/Los_Angeles', $z->resolve('ID', -116.8, 47.7));
    }
}
