<?php declare(strict_types = 1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Unable to resolve the template type T in call to method Mage_Directory_Block_Data::sortCountryOptions()',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Directory/Block/Data.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
