<?php

namespace Bugsnag\BugsnagLaravel\Tests;

use Bugsnag\BugsnagLaravel\OomBootstrapper;
use PHPUnit_Framework_TestCase as TestCase;

class OomBootstrapperTest extends TestCase
{
    public function testItOnlyReservesMemoryOnceWhenBootstrappedRepeatedly()
    {
        (new OomBootstrapper())->bootstrap();

        $before = memory_get_usage();

        for ($i = 0; $i < 10; $i++) {
            (new OomBootstrapper())->bootstrap();
        }

        $this->assertLessThan(1024 * 256, memory_get_usage() - $before);
    }
}
