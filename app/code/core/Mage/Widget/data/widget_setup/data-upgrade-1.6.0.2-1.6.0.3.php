<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Widget
 */

/**
 * Remove the parameters their widget type does not declare in widget.xml from stored widget
 * instances, and rebuild their storefront layout updates without them.
 *
 * Saving a widget instance now keeps only the parameters its type declares, and only those reach
 * the widget block. Instances saved before may still hold other parameters, which their layout
 * updates pass to the block. The layout updates keep their ids, handles, sort orders, store links,
 * block names, templates and declared parameters.
 *
 * Which parameters a type declares is only known while the module that provides it is enabled.
 * Layout updates of instances whose type is not declared now (for example because its module is
 * disabled during this upgrade), and layout updates that do not have the shape the widget generator
 * produces, are removed as the 1.6.0.2 data upgrade removes them: the 1.6.0.2 upgrade only removed
 * those of the types that were undeclared when it ran. Enable the module and save each of those
 * widget instances again to regenerate their layout updates with the declared parameters only. The
 * instances themselves, and their stored parameters, are kept: saving drops the undeclared ones.
 * Stored parameters that are not a serialized array are left as they are; the widget uses none of
 * them.
 *
 * Each change is written to var/log/widget_instance_cleanup.log before it is made, with the
 * previous parameters or layout update XML, so it can be reviewed.
 */

use Monolog\Level;

if (!isset($this) || !$this instanceof Mage_Core_Model_Resource_Setup) {
    return;
}

$installer = $this;
$installer->startSetup();

// Read the widget declarations of the modules enabled now, not a list cached before this upgrade
Mage::app()->removeCache('widget_config');
Mage::getSingleton('widget/widget')->resetDeclaredTypes();

$log = static function (string $message): void {
    Mage::log($message, Level::Warning, 'widget_instance_cleanup.log', true);
};
// Encoded: stored parameters and XML may contain quotes, markup or line breaks
$encode = static fn(mixed $data): string => json_encode(
    $data,
    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR,
);

/** @var Mage_Widget_Model_Resource_Widget_Instance $resource */
$resource = Mage::getResourceSingleton('widget/widget_instance');

$resource->deleteUnexpectedLayoutUpdates(static function (array $removals) use ($log, $encode): void {
    foreach ($removals as $removal) {
        $advice = $removal['reason'] === Mage_Widget_Model_Widget_Instance::LAYOUT_UPDATE_UNDECLARED_TYPE
            ? 'Its undeclared parameters cannot be identified while the type is not declared. If the module that provides this widget type was disabled during the upgrade, enable it and save the widget instance again to regenerate its layout updates. Otherwise delete the widget instance.'
            : 'Review the widget instance and save it again to regenerate its layout updates.';
        $log(sprintf(
            'Removing layout update #%d of widget instance #%d (type %s): %s. %s Removed layout update: %s',
            $removal['layout_update_id'],
            $removal['instance_id'],
            $encode($removal['type']),
            $removal['reason'],
            $advice,
            $encode($removal),
        ));
    }
});

$resource->removeUndeclaredInstanceParameters(static function (array $updates) use ($log, $encode): void {
    foreach ($updates as $update) {
        $log(sprintf(
            'Removing parameters %s from widget instance #%d (type %s): its type does not declare them in widget.xml, so the widget form never shows them. Previous parameters: %s',
            $encode($update['removed']),
            $update['instance_id'],
            $encode($update['type']),
            $encode($update['widget_parameters']),
        ));
    }
});

$resource->rebuildLayoutUpdatesWithUndeclaredParameters(static function (array $updates) use ($log, $encode): void {
    foreach ($updates as $update) {
        $log(sprintf(
            'Rebuilding layout update #%d of widget instance #%d (type %s) without the parameters %s, which its type does not declare in widget.xml. Previous layout update XML: %s',
            $update['layout_update_id'],
            $update['instance_id'],
            $encode($update['type']),
            $encode($update['removed']),
            $encode($update['xml']),
        ));
    }
});

// Clean (not just invalidate) the caches that hold widget layout, so the changed updates are used now.
// This runs every time: a rerun after a run that stopped part way changes nothing, but its changes may not be cached yet.
$config = Mage::getConfig();
$cacheTypes = $config instanceof Mage_Core_Model_Config
    ? $config->getNode(Mage_Widget_Model_Widget_Instance::XML_NODE_RELATED_CACHE)
    : false;
if ($cacheTypes instanceof Mage_Core_Model_Config_Element) {
    $cacheTypes = $cacheTypes->asArray();
    foreach (is_array($cacheTypes) ? array_keys($cacheTypes) : [] as $cacheType) {
        Mage::app()->getCacheInstance()->cleanType($cacheType);
    }
}

$installer->endSetup();
