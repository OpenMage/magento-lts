<?php declare(strict_types = 1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Binary operation "*=" between float|string and 1 results in an error.',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Bundle/Model/Product/Price.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
