<?php declare(strict_types = 1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in /, float|null given on the right side.',
    'count' => 4,
    'path' => __DIR__ . '/../app/code/core/Mage/Sales/Model/Order/Creditmemo/Item.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in /, float|null given on the right side.',
    'count' => 2,
    'path' => __DIR__ . '/../app/code/core/Mage/Sales/Model/Order/Invoice/Item.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in /, float|null given on the right side.',
    'count' => 2,
    'path' => __DIR__ . '/../app/code/core/Mage/Sales/Model/Order/Item.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Only numeric types are allowed in /, float|null given on the right side.',
    'count' => 2,
    'path' => __DIR__ . '/../app/code/core/Mage/Weee/Model/Total/Creditmemo/Weee.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
