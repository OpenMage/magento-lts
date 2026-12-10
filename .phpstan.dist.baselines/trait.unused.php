<?php declare(strict_types = 1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Trait OpenMage\\Tests\\Unit\\Traits\\DataProvider\\Mage\\Dataflow\\Model\\Convert\\Adapter\\Http\\CurlTrait is used zero times and is not analysed.',
    'count' => 1,
    'path' => __DIR__ . '/../tests/unit/Traits/DataProvider/Mage/Dataflow/Model/Convert/Adapter/Http/CurlTrait.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Trait OpenMage\\Tests\\Unit\\Traits\\DataProvider\\Mage\\Downloadable\\Helper\\DownloadTrait is used zero times and is not analysed.',
    'count' => 1,
    'path' => __DIR__ . '/../tests/unit/Traits/DataProvider/Mage/Downloadable/Helper/DownloadTrait.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Trait OpenMage\\Tests\\Unit\\Traits\\DataProvider\\Mage\\Oauth\\Model\\ServerTrait is used zero times and is not analysed.',
    'count' => 1,
    'path' => __DIR__ . '/../tests/unit/Traits/DataProvider/Mage/Oauth/Model/ServerTrait.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Trait OpenMage\\Tests\\Unit\\Traits\\DataProvider\\Mage\\SalesRule\\Model\\ObserverTrait is used zero times and is not analysed.',
    'count' => 1,
    'path' => __DIR__ . '/../tests/unit/Traits/DataProvider/Mage/SalesRule/Model/ObserverTrait.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Trait OpenMage\\Tests\\Unit\\Traits\\DataProvider\\Mage\\SalesRule\\Model\\RuleTrait is used zero times and is not analysed.',
    'count' => 1,
    'path' => __DIR__ . '/../tests/unit/Traits/DataProvider/Mage/SalesRule/Model/RuleTrait.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
