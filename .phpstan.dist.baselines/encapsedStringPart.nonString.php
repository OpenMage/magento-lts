<?php declare(strict_types = 1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Part $formModel (object|false) of encapsed string cannot be cast to string.',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Api2/Model/Resource/Validator/Eav.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Part $reg (array<string>|string) of encapsed string cannot be cast to string.',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Core/Model/File/Validator/AvailablePath.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
