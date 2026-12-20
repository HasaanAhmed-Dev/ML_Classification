<?php
declare(strict_types=1);

// Minimal dependency-free tests:  php tests/run_tests.php   (exit code 1 on failure)
require __DIR__ . '/../src/Gateway.php';

$failures = 0;
function check(string $name, bool $condition): void
{
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL') . "  $name\n";
    if (!$condition) {
        $failures++;
    }
}

check('valid object of numbers is accepted', Gateway::validate(['a' => 1, 'b' => 2.5]) === []);
check('empty object is rejected', Gateway::validate([]) !== []);
check('JSON list is rejected', Gateway::validate([1, 2, 3]) !== []);
check('string value is rejected', Gateway::validate(['a' => 'abc']) !== []);
check('boolean value is rejected', Gateway::validate(['a' => true]) !== []);
check('null value is rejected', Gateway::validate(['a' => null]) !== []);
check('infinite value is rejected', Gateway::validate(['a' => INF]) !== []);
check('non-array body is rejected', Gateway::validate('text') !== []);

$offline = new Gateway('http://127.0.0.1:1', 2);   // nothing listens on port 1
[$status, $body] = $offline->predict(['a' => 1]);
check('unreachable model service gives HTTP 502', $status === 502 && isset($body['error']));

echo $failures === 0 ? "\nAll tests passed\n" : "\n$failures test(s) failed\n";
exit($failures === 0 ? 0 : 1);
