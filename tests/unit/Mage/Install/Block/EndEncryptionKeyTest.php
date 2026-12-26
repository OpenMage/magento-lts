<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Install\Block;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Install_Block_End as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

/**
 * GHSA-86q2-h4f7-v62q: the installer's final block shows only a key the installation wizard gives it
 */
final class EndEncryptionKeyTest extends OpenMageTest
{
    #[Group('Block')]
    public function testGetEncryptionKeyDoesNotReadTheConfiguration(): void
    {
        $config = Mage::getConfig();
        self::assertNotNull($config);
        $previousKey = (string) $config->getNode('global/crypt/key');
        $config->setNode('global/crypt/key', 'configured-key');

        try {
            $subject = new Subject();
            self::assertSame('', $subject->getEncryptionKey());
        } finally {
            $config->setNode('global/crypt/key', $previousKey);
        }
    }

    #[Group('Block')]
    public function testGetEncryptionKeyReturnsTheKeySetOnTheBlock(): void
    {
        $subject = new Subject();
        $subject->setEncryptionKey('wizard-key');

        self::assertSame('wizard-key', $subject->getEncryptionKey());
    }
}
