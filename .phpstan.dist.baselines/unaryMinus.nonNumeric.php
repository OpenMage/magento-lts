<?php declare(strict_types = 1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in unary -, float|null given.',
    'count' => 4,
    'path' => __DIR__ . '/../app/code/core/Mage/SalesRule/Model/Quote/Discount.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
