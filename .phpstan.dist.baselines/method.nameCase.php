<?php declare(strict_types = 1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Call to method Mage_Catalog_Model_Product_Option_Value::getStorePrice() with incorrect case: getstorePrice',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Adminhtml/Block/Catalog/Product/Edit/Tab/Options/Option.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Call to method Mage_Customer_Model_Customer::getFirstname() with incorrect case: getFirstName',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Newsletter/Model/Resource/Problem/Collection.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Call to method Mage_Customer_Model_Customer::getLastname() with incorrect case: getLastName',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Newsletter/Model/Resource/Problem/Collection.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
