<?php declare(strict_types = 1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in /, float|null given on the left side.',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Bundle/Model/Product/Price.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in /, float|null given on the left side.',
    'count' => 2,
    'path' => __DIR__ . '/../app/code/core/Mage/Sales/Model/Order/Creditmemo/Total/Tax.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in /, float|null given on the left side.',
    'count' => 5,
    'path' => __DIR__ . '/../app/code/core/Mage/Sales/Model/Quote/Item/Abstract.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in /, int|null given on the left side.',
    'count' => 2,
    'path' => __DIR__ . '/../app/code/core/Mage/SalesRule/Model/Coupon/Massgenerator.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in /, float|int|null given on the left side.',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/SalesRule/Model/Validator.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in /, float|null given on the left side.',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Shipping/Model/Shipping.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in /, float|null given on the left side.',
    'count' => 4,
    'path' => __DIR__ . '/../app/code/core/Mage/Tax/Model/Sales/Total/Quote/Tax.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
