--TEST--
The OomBootstrapper should not crash when bugsnag is in the DI container
--FILE--
<?php

use Bugsnag\BugsnagLaravel\OomBootstrapper;

class FakeClient
{
    public function getMemoryLimitIncrease()
    {
        echo "'getMemoryLimitIncrease' was called!\n";

        // Memory usage after an OOM can be a whole 2MB chunk over the limit,
        // so a tiny increase is rejected by PHP. Use the client's 5MB default
        return 5 * 1024 * 1024;
    }
}

class FakeContainer
{
    public function bound($abstract)
    {
        echo "'bound' was called!\n";

        return $abstract === 'bugsnag';
    }
}

function app($alias = null) {
    echo "'app' was called!\n";

    if ($alias === null) {
        return new FakeContainer();
    }

    if ($alias === 'bugsnag') {
        return new FakeClient();
    }

    throw new UnexpectedValueException("Unknown alias '{$alias}' given");
}

require __DIR__.'/../../src/OomBootstrapper.php';

(new OomBootstrapper())->bootstrap();

ini_set('memory_limit', '5M');

$i = 0;

gc_disable();

while ($i++ < 12345678) {
    $a = new stdClass;
    $a->b = $a;
}

echo "No OOM!\n";
?>
--SKIPIF--
<?php
if (PHP_MAJOR_VERSION < 7) {
    echo "SKIP - PHP 5 does not run OOM in this test";
}
if (PHP_VERSION_ID < 80200) {
    echo 'SKIP — PHP < 8.2 does not run shutdown functions after an OOM, see pre-php8.2';
}
if (PHP_VERSION_ID >= 80500) {
    echo 'SKIP — this test has a different output in PHP 8.5+';
}
?>
--EXPECTF--
Fatal error: Allowed memory size of %d bytes exhausted (tried to allocate %d bytes) in %s on line %d
'app' was called!
'bound' was called!
'app' was called!
'getMemoryLimitIncrease' was called!
'getMemoryLimitIncrease' was called!
