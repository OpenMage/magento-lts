<?php declare(strict_types = 1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in *, float|null given on the right side.',
    'count' => 3,
    'path' => __DIR__ . '/../app/code/core/Mage/Bundle/Model/Product/Price.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in *, float|null given on the right side.',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/CatalogInventory/Model/Observer.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in *, float|null given on the right side.',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Directory/Model/Currency/Filter.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in *, float|null given on the right side.',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Downloadable/Model/Observer.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in *, float|null given on the right side.',
    'count' => 6,
    'path' => __DIR__ . '/../app/code/core/Mage/Sales/Model/Order/Creditmemo/Item.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in *, float|null given on the right side.',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Sales/Model/Order/Creditmemo/Total/Cost.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in *, float|null given on the right side.',
    'count' => 2,
    'path' => __DIR__ . '/../app/code/core/Mage/Sales/Model/Order/Creditmemo/Total/Discount.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in *, float|null given on the right side.',
    'count' => 4,
    'path' => __DIR__ . '/../app/code/core/Mage/Sales/Model/Order/Creditmemo/Total/Tax.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in *, float|null given on the right side.',
    'count' => 4,
    'path' => __DIR__ . '/../app/code/core/Mage/Sales/Model/Order/Invoice/Item.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in *, float|null given on the right side.',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Sales/Model/Order/Invoice/Total/Cost.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in *, float|null given on the right side.',
    'count' => 2,
    'path' => __DIR__ . '/../app/code/core/Mage/Sales/Model/Order/Invoice/Total/Discount.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in *, float|null given on the right side.',
    'count' => 4,
    'path' => __DIR__ . '/../app/code/core/Mage/Sales/Model/Order/Invoice/Total/Tax.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in *, float|null given on the right side.',
    'count' => 2,
    'path' => __DIR__ . '/../app/code/core/Mage/Sales/Model/Order/Item.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in *, float|null given on the right side.',
    'count' => 8,
    'path' => __DIR__ . '/../app/code/core/Mage/Sales/Model/Order/Payment.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in *, float|int|null given on the right side.',
    'count' => 12,
    'path' => __DIR__ . '/../app/code/core/Mage/SalesRule/Model/Validator.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in *, float|null given on the right side.',
    'count' => 2,
    'path' => __DIR__ . '/../app/code/core/Mage/SalesRule/Model/Validator.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in *, float|null given on the right side.',
    'count' => 12,
    'path' => __DIR__ . '/../app/code/core/Mage/Weee/Model/Total/Creditmemo/Weee.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in *, float|null given on the right side.',
    'count' => 12,
    'path' => __DIR__ . '/../app/code/core/Mage/Weee/Model/Total/Invoice/Weee.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in *, float|null given on the right side.',
    'count' => 4,
    'path' => __DIR__ . '/../app/code/core/Mage/Weee/Model/Total/Quote/Weee.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
