<?php declare(strict_types = 1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Loose comparison using == between float and float will always evaluate to true.',
    'count' => 2,
    'path' => __DIR__ . '/../app/design/frontend/base/default/template/catalog/rss/product/price.phtml',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
