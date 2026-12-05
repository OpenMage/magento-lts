<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Oauth2\Helper;

use Iterator;
use Mage;
use Mage_Oauth2_Helper_Data as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

/**
 * @group Mage_Oauth2
 */
final class DataTest extends OpenMageTest
{
    protected function tearDown(): void
    {
        Mage::app()->getStore()->resetConfig();
        parent::tearDown();
    }

    /**
     * expires_at is an unsigned INT, so an unbounded lifetime would make every token insert fail
     *
     * @dataProvider provideLifetimes
     */
    public function testGetTokenLifetime(int $expectedHours, string $configured): void
    {
        Mage::app()->getStore()->setConfig(Subject::XML_PATH_TOKEN_LIFETIME, $configured);

        /** @var Subject $helper */
        $helper = Mage::helper('oauth2');
        self::assertSame($expectedHours * 3600, $helper->getTokenLifetime());
    }

    public static function provideLifetimes(): Iterator
    {
        yield 'configured' => [8, '8'];
        yield 'empty falls back to the default' => [4, ''];
        yield 'zero falls back to the default' => [4, '0'];
        yield 'capped at 30 days' => [720, '1000000'];
    }

    public function testSecretsAreBase64UrlWithoutPadding(): void
    {
        /** @var Subject $helper */
        $helper = Mage::helper('oauth2');
        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/', $helper->generateSecret());
        self::assertNotSame($helper->generateSecret(), $helper->generateSecret());
    }
}
