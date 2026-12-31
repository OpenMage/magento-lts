<?php declare(strict_types = 1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Property $_productCollection references deprecated class Mage_Wishlist_Model_Resource_Product_Collection in its type:
after 1.4.2.0',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Wishlist/Helper/Data.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
