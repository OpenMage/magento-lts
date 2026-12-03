<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model\Email;

use FilesystemIterator;
use Mage;
use Mage_Core_Model_Email_Transport as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model\Email\TransportTrait;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class TransportTest extends OpenMageTest
{
    use TransportTrait;

    /**
     * @group Model
     * @dataProvider provideValidReturnPath
     */
    public function testCreateForReturnPathSetsEnvelopeSender(string $email): void
    {
        self::assertTrue(Subject::isValidReturnPath($email));

        $transport = Subject::createForReturnPath($email);
        self::assertInstanceOf(Subject::class, $transport);
        self::assertSame('-f' . $email, $transport->parameters);
    }

    /**
     * @group Model
     * @dataProvider provideInvalidReturnPath
     */
    public function testCreateForReturnPathRefusesUnsafeAddress(mixed $email): void
    {
        self::assertFalse(Subject::isValidReturnPath($email));
        self::assertNull(Subject::createForReturnPath($email));
    }

    /**
     * @group Model
     */
    public function testCreateForReturnPathWithoutReturnPath(): void
    {
        self::assertNull(Subject::createForReturnPath(null));
    }

    /**
     * Every sendmail transport with an envelope sender (the email template and the email queue) must be built by
     * createForReturnPath() and passed to the one message it belongs to.
     *
     * @group Model
     */
    public function testNoOtherCodeBuildsSendmailParameters(): void
    {
        $baseDir = Mage::getBaseDir();
        $offenders = [];
        foreach (['app/code/core', 'lib/Varien'] as $dir) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($baseDir . '/' . $dir, FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if (!$file instanceof SplFileInfo) {
                    continue;
                }

                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $code = (string) file_get_contents($file->getPathname());
                if (str_contains($code, 'setDefaultTransport(')
                    || (str_contains($code, 'new Zend_Mail_Transport_Sendmail(') && !str_ends_with($file->getPathname(), '/Mage/Core/Model/Email/Transport.php'))
                ) {
                    $offenders[] = substr($file->getPathname(), strlen($baseDir) + 1);
                }
            }
        }

        self::assertSame([], $offenders);
    }
}
