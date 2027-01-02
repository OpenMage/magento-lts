<?php declare(strict_types = 1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Comparison operation "<" between int<1, max> and 1 is always false.',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Captcha/Model/Zend.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
