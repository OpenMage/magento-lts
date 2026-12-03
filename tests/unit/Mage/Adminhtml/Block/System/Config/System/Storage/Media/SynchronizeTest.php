<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\System\Config\System\Storage\Media;

use Mage_Adminhtml_Block_System_Config_System_Storage_Media_Synchronize as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\System\Config\System\Storage\Media\SynchronizeTrait;

final class SynchronizeTest extends OpenMageTest
{
    use SynchronizeTrait;

    /**
     * The last synchronisation's connection name is stored data: the template prints it as a JSON string and the
     * storage type as an integer
     *
     * @group Block
     * @group runInSeparateProcess
     * @runInSeparateProcess
     */
    public function testTemplateEncodesSyncStorageParams(): void
    {
        $subject = $this->createPartialMock(
            Subject::class,
            ['getSyncStorageParams', 'getButtonHtml', 'getAjaxSyncUrl', 'getAjaxStatusUpdateUrl'],
        );
        $subject->method('getSyncStorageParams')->willReturn([
            'storage_type' => '1);alert(1);//',
            'connection_name' => "x');alert(1);//</script><script>alert(2)</script>",
        ]);
        $subject->method('getButtonHtml')->willReturn('');
        $subject->method('getAjaxSyncUrl')->willReturn('');
        $subject->method('getAjaxStatusUpdateUrl')->willReturn('');
        $subject->setArea('adminhtml')->setTemplate('system/config/system/storage/media/synchronize.phtml');

        $html = $subject->toHtml();

        self::assertStringContainsString(
            'addAllowedStorage(1, "x\');alert(1);\/\/<\/script><script>alert(2)<\/script>");',
            (string) $html,
        );
        self::assertSame(1, substr_count($html, '</script>'));
    }
}
