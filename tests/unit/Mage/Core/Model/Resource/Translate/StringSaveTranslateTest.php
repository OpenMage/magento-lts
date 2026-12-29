<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model\Resource\Translate;

use Mage_Core_Model_Resource_Translate_String;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use Magento_Db_Adapter_Pdo_Mysql;
use Varien_Db_Select;

/**
 * Typing the string itself into the inline translation form removes the saved translation, also when the string is
 * one that is saved in a sanitized form
 */
final class StringSaveTranslateTest extends OpenMageTest
{
    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function provideSaves(): iterable
    {
        // string, saved translation, translation as the inline translation model passes it, expected write
        yield 'string typed back' => ['Mage_Page::Account', 'Konto', 'Account', 'delete'];
        yield 'string with an apostrophe typed back' => ["Mage_Customer::Don't have an account?", 'Pas de compte ?', 'Don’t have an account?', 'delete'];
        yield 'string with quotes and "<" typed back' => ['Mage_Cron::Web > "Secure"', 'Web > Sicher', 'Web &gt; “Secure”', 'delete'];
        yield 'string with a separator typed back' => ['Mage_Cron::Invalid callback: %s::%s does not exist', 'Ungültig', 'Invalid callback: %s::%s does not exist', 'delete'];
        yield 'other translation' => ["Mage_Customer::Don't have an account?", 'Pas de compte ?', 'Vous n’avez pas de compte ?', 'update'];
        yield 'same translation' => ['Mage_Page::Account', 'Konto', 'Konto', 'none'];
    }

    #[DataProvider('provideSaves')]
    public function testSaveTranslate(string $string, string $saved, string $translate, string $expected): void
    {
        $adapter = $this->getMockBuilder(Magento_Db_Adapter_Pdo_Mysql::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['select', 'fetchRow', 'delete', 'update', 'insert'])
            ->getMock();
        $select = $this->createMock(Varien_Db_Select::class);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnSelf();
        $adapter->method('select')->willReturn($select);
        $adapter->method('fetchRow')->willReturn(['key_id' => 7, 'translate' => $saved]);
        $adapter->expects($expected === 'delete' ? self::once() : self::never())->method('delete')
            ->with('core_translate', ['key_id=?' => 7]);
        $adapter->expects($expected === 'update' ? self::once() : self::never())->method('update')
            ->with('core_translate', ['translate' => $translate], ['key_id=?' => 7]);
        $adapter->expects(self::never())->method('insert');

        $resource = new class extends Mage_Core_Model_Resource_Translate_String {
            public Magento_Db_Adapter_Pdo_Mysql $adapter;

            protected function _getWriteAdapter()
            {
                return $this->adapter;
            }

            /**
             * The table name needs a database connection
             */
            public function getMainTable()
            {
                return 'core_translate';
            }
        };
        $resource->adapter = $adapter;

        $resource->saveTranslate($string, $translate, 'en_US', 0);
    }
}
