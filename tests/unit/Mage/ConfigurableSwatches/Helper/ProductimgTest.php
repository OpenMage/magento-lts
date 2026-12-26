<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\ConfigurableSwatches\Helper;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage;
use Mage_Catalog_Model_Product_Media_Config;
use Mage_ConfigurableSwatches_Helper_Productimg as Subject;
use Override;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\ConfigurableSwatches\Helper\ProductimgTrait;
use ReflectionMethod;
use Varien_Io_File;

final class ProductimgTest extends OpenMageTest
{
    use ProductimgTrait;

    private const MEDIA_CONFIG_KEY = '_singleton/catalog/product_media_config';

    /**
     * Temporary directory that holds the product media directory ("base") and files outside it
     */
    private string $root = '';

    private mixed $mediaConfig = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir() . DS . 'openmage-swatch-' . bin2hex(random_bytes(6));
        mkdir($this->root . '/base/c/a', 0777, true);
        mkdir($this->root . '/private', 0777, true);
        touch($this->root . '/private/canary.png');
        $base = $this->root . '/base';
        $this->mediaConfig = Mage::registry(self::MEDIA_CONFIG_KEY);
        Mage::unregister(self::MEDIA_CONFIG_KEY);
        Mage::register(self::MEDIA_CONFIG_KEY, new class ($base) extends Mage_Catalog_Model_Product_Media_Config {
            public function __construct(private readonly string $base) {}

            #[Override]
            public function getBaseMediaPath()
            {
                return $this->base;
            }
        });
    }

    protected function tearDown(): void
    {
        Mage::unregister(self::MEDIA_CONFIG_KEY);
        if ($this->mediaConfig !== null) {
            Mage::register(self::MEDIA_CONFIG_KEY, $this->mediaConfig);
        }

        (new Varien_Io_File())->rmdir($this->root, true);
        parent::tearDown();
    }

    /**
     * A product swatch whose gallery file leaves the product media directory is not resized
     */
    #[Group('Helper')]
    #[DataProvider('provideResizeSwatchImageOutsideData')]
    public function testResizeSwatchImageRefusesFileOutsideMediaDirectory(string $filename): void
    {
        $method = new ReflectionMethod(Subject::class, '_resizeSwatchImage');

        self::assertFalse($method->invoke(Mage::helper('configurableswatches/productimg'), $filename, 'product', 21, 21));
    }

    /**
     * @return Generator<string, array{string}>
     */
    public static function provideResizeSwatchImageOutsideData(): Generator
    {
        yield 'parent segments' => ['/../private/canary.png'];
    }
}
