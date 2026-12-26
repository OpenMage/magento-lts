<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model;

use PHPUnit\Framework\Attributes\Group;
use Override;
use Mage;
use Mage_Core_Model_App;
use Mage_Core_Model_Store;
use Mage_Core_Model_Url as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model\UrlTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;

final class UrlTest extends OpenMageTest
{
    use UrlTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('core/url');
    }

    #[Group('Model')]
    public function testEscape(): void
    {
        self::assertSame('%22%27%3E%3C', self::$subject->escape('"\'><'));
    }

    #[Group('Model')]
    public function testGetSecure(): void
    {
        self::assertIsBool(self::$subject->getSecure());
    }

    /**
     * Only a Referer on a store domain is own origin: a request without one has no known origin
     */
    #[DataProvider('provideIsOwnOriginUrl')]
    #[Group('Model')]
    public function testIsOwnOriginUrl(bool $expected, ?string $referer): void
    {
        $property = new ReflectionProperty(Mage_Core_Model_App::class, '_stores');
        $stores = $property->getValue(Mage::app());
        $request = Mage::app()->getFrontController()->getRequest();
        $previousReferer = $request->getServer('HTTP_REFERER');

        $added = $stores;
        foreach (['shop.example', 'other-shop.example'] as $index => $host) {
            $store = $this->createPartialMock(Mage_Core_Model_Store::class, ['getId', 'getBaseUrl']);
            $store->method('getId')->willReturn(9000 + $index);
            $store->method('getBaseUrl')->willReturn('https://' . $host . '/');
            $added[9000 + $index] = $store;
        }

        $property->setValue(Mage::app(), $added);
        unset($_SERVER['HTTP_REFERER']);
        if ($referer !== null) {
            $_SERVER['HTTP_REFERER'] = $referer;
        }

        try {
            self::assertSame($expected, self::$subject->isOwnOriginUrl());
        } finally {
            $property->setValue(Mage::app(), $stores);
            unset($_SERVER['HTTP_REFERER']);
            if ($previousReferer !== null) {
                $_SERVER['HTTP_REFERER'] = $previousReferer;
            }
        }
    }
}
