<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecureDefaultsTest extends TestCase
{
    public function test_no_objects_are_restored_from_the_session_and_the_cache(): void
    {
        $this->assertSame('json', config('session.serialization'));
        $this->assertFalse(config('cache.serializable_classes'));
    }
}
