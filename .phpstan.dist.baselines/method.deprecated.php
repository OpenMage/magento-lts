<?php declare(strict_types = 1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Call to deprecated method isValidForSend() of class Mage_Newsletter_Model_Template.',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Adminhtml/Block/Newsletter/Template/Grid/Renderer/Action.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Call to deprecated method _getCollectionNames() of class Mage_Adminhtml_Report_StatisticsController.',
    'count' => 2,
    'path' => __DIR__ . '/../app/code/core/Mage/Adminhtml/controllers/Report/StatisticsController.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Call to deprecated method clear() of class Mage_Eav_Model_Config.',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Catalog/Model/Entity/Attribute.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Call to deprecated method setDestination() of class Zend_File_Transfer_Adapter_Abstract:
Will be changed to be a filter!!!',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Catalog/Model/Product/Type/Abstract.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Call to deprecated method clear() of class Mage_Eav_Model_Config.',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Catalog/Model/Resource/Eav/Attribute.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Call to deprecated method clear() of class Mage_Eav_Model_Config.',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Eav/Model/Attribute.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Call to deprecated method _getHtml() of class Mage_Page_Block_Html_Topmenu:
since 1.8.2.0 use child block catalog.topnav.renderer instead',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Page/Block/Html/Topmenu.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Call to deprecated method getFormated() of class Mage_Customer_Model_Address_Abstract:
for public function format',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Paypal/Block/Express/Review.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Call to deprecated method aggregate() of class Mage_Tag_Model_Resource_Tag.',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Tag/Model/Tag.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Call to deprecated method _processLocalizedQty() of class Mage_Wishlist_Controller_Abstract.',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Wishlist/Controller/Abstract.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Call to deprecated method _processLocalizedQty() of class Mage_Wishlist_Controller_Abstract.',
    'count' => 1,
    'path' => __DIR__ . '/../app/code/core/Mage/Wishlist/controllers/IndexController.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
