<?php declare(strict_types = 1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $array of function usort contains unresolvable type.',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Weee/Block/Renderer/Weee/Tax.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
