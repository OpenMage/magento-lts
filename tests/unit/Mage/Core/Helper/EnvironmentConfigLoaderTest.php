<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Helper;

use Override;
use Mage_Core_Model_Store;
use Generator;
use Mage;
use Mage_Core_Exception;
use Mage_Core_Helper_EnvironmentConfigLoader;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionProperty;
use Varien_Simplexml_Config;

/**
 * @group Mage_Core_EnvLoader
 */
final class EnvironmentConfigLoaderTest extends OpenMageTest
{
    public const XML_PATH_GENERAL = 'general/store_information/name';

    public const XML_PATH_DEFAULT = 'default/general/store_information/name';

    public const XML_PATH_WEBSITE = 'websites/base/general/store_information/name';

    public const XML_PATH_STORE = 'stores/german/general/store_information/name';

    private const ENV_TEST_STORES = ['german_ch', 'german', 'german-at'];

    private string $testXml;

    private const WEBSITES = [
        'base' => self::ENV_TEST_STORES,
    ];

    private static array $storeData = [];

    /**
     * @throws Mage_Core_Exception
     */
    protected function setUp(): void
    {
        Mage::setRoot();
        $this->testXml = $this->getTestXml();
        Mage::unregister(Mage_Core_Helper_EnvironmentConfigLoader::REGISTRY_KEY);
    }

    #[Override]
    public static function setUpBeforeClass(): void
    {
        Mage::app('admin');
        foreach (self::WEBSITES as $websiteCode => $stores) {
            foreach ($stores as $storeCode) {
                self::$storeData[$websiteCode][$storeCode]
                    = self::bootstrapTestStore($websiteCode, $storeCode);
            }
        }
    }

    public static function tearDownAfterClass(): void
    {
        foreach (array_keys(self::WEBSITES) as $websiteCode) {
            self::cleanupTestWebsite($websiteCode);
        }
    }

    /**
     * @group Helper
     */
    public function testStoresAreCreated(): void
    {
        foreach (self::$storeData as $stores) {
            foreach ($stores as $storeCode => $data) {
                $store = Mage::app()->getStore($data['store_id']);
                self::assertInstanceOf(Mage_Core_Model_Store::class, $store);
                self::assertTrue((bool) $store->getIsActive(), "{$storeCode} is not active");
                self::assertEquals($data['store_id'], (int) $store->getId());
                self::assertEquals($data['website_id'], (int) $store->getWebsiteId());
            }
        }
    }

    /**
     * @group Helper
     */
    public function testBuildPath(): void
    {
        $environmentConfigLoaderHelper = new EnvironmentConfigLoaderTestHelper();
        $path = $environmentConfigLoaderHelper->exposedBuildPath('GENERAL', 'STORE_INFORMATION', 'NAME');
        self::assertSame(self::XML_PATH_GENERAL, $path);
    }

    /**
     * @group Helper
     */
    public function testEnvFilter(): void
    {
        $environmentConfigLoaderHelper = new EnvironmentConfigLoaderTestHelper();
        /** @phpstan-ignore method.internal */
        $environmentConfigLoaderHelper->setEnvStore([
            'OPENMAGE_CONFIG__DEFAULT__GENERAL__STORE_INFORMATION__NAME' => 'some_value',
        ]);
        // empty because env flag is not set
        $env = $environmentConfigLoaderHelper->getEnv();
        self::assertIsArray($env);
        self::assertCount(0, $env);
        /** @phpstan-ignore method.internal */
        $environmentConfigLoaderHelper->setEnvStore([
            'OPENMAGE_CONFIG__DEFAULT__GENERAL__STORE_INFORMATION__NAME' => 'some_value',
            'OPENMAGE_CONFIG_OVERRIDE_ALLOWED' => 1, // enable feature
        ]);
        // flag is set => feature is enabled
        $env = $environmentConfigLoaderHelper->getEnv();
        self::assertIsArray($env);
        self::assertNotCount(0, $env);
    }

    /**
     * @group Helper
     */
    public function testBuildNodePath(): void
    {
        $environmentConfigLoaderHelper = new EnvironmentConfigLoaderTestHelper();
        $nodePath = $environmentConfigLoaderHelper->exposedBuildNodePath('DEFAULT', self::XML_PATH_GENERAL);
        self::assertSame(self::XML_PATH_DEFAULT, $nodePath);
    }

    /**
     * @group Helper
     */
    public function testXmlHasTestStrings(): void
    {
        $xml = new Varien_Simplexml_Config();
        $xml->loadString($this->testXml);
        self::assertSame('test_default', (string) $xml->getNode(self::XML_PATH_DEFAULT));
        self::assertSame('test_website', (string) $xml->getNode(self::XML_PATH_WEBSITE));
        self::assertSame('test_store', (string) $xml->getNode(self::XML_PATH_STORE));
    }

    /**
     * @dataProvider envOverridesCorrectConfigKeysDataProvider
     * @group Helper
     *
     * @param array<string, string> $config
     */
    public function testEnvOverridesForValidConfigKeys(array $config): void
    {
        $xmlDefault = new Varien_Simplexml_Config();
        $xmlDefault->loadString($this->testXml);

        $xml = new Varien_Simplexml_Config();
        $xml->loadString($this->testXml);


        $loader = new Mage_Core_Helper_EnvironmentConfigLoader();
        /** @phpstan-ignore method.internal */
        $loader->setEnvStore([
            'OPENMAGE_CONFIG_OVERRIDE_ALLOWED' => 1,
            $config['env_path'] => $config['value'],
        ]);
        $loader->overrideEnvironment($xml);

        $configPath = $config['xml_path'];
        $defaultValue = $xmlDefault->getNode($configPath);
        $valueAfterOverride = $xml->getNode($configPath);

        // assert
        $expected = (string) $defaultValue;
        $actual = (string) $valueAfterOverride;
        self::assertNotSame($expected, $actual, 'Default value was not overridden.');
    }

    public static function envOverridesCorrectConfigKeysDataProvider(): Generator
    {
        $defaultPath = 'OPENMAGE_CONFIG__DEFAULT__GENERAL__STORE_INFORMATION__NAME';
        $defaultPathWithDash = 'OPENMAGE_CONFIG__DEFAULT__GENERAL__FOO-BAR__NAME';
        $defaultPathWithUnderscore = 'OPENMAGE_CONFIG__DEFAULT__GENERAL__FOO_BAR__NAME';
        $defaultPathWithDigitInGroup = 'OPENMAGE_CONFIG__DEFAULT__CARRIERS__FOOBAR6__ACTIVE';
        $defaultPathWithDigitInSection = 'OPENMAGE_CONFIG__DEFAULT__FOO2__BAR__NAME';

        $websitePath = 'OPENMAGE_CONFIG__WEBSITES__BASE__GENERAL__STORE_INFORMATION__NAME';

        $storeWithDashPath = 'OPENMAGE_CONFIG__STORES__GERMAN-AT__GENERAL__STORE_INFORMATION__NAME';
        $storeWithUnderscorePath = 'OPENMAGE_CONFIG__STORES__GERMAN_CH__GENERAL__STORE_INFORMATION__NAME';
        $storePath = 'OPENMAGE_CONFIG__STORES__GERMAN__GENERAL__STORE_INFORMATION__NAME';

        yield 'Case DEFAULT overrides #1.' => [[
            'case'     => 'DEFAULT',
            'xml_path' => self::XML_PATH_DEFAULT,
            'env_path' => $defaultPath,
            'value'    => 'default_new_value',
        ]];
        yield 'Case DEFAULT overrides #2.' => [[
            'case'     => 'DEFAULT',
            'xml_path' => 'default/general/foo-bar/name',
            'env_path' => $defaultPathWithDash,
            'value'    => 'baz',
        ]];
        yield 'Case DEFAULT overrides #3.' => [[
            'case'     => 'DEFAULT',
            'xml_path' => 'default/general/foo_bar/name',
            'env_path' => $defaultPathWithUnderscore,
            'value'    => 'baz',
        ]];
        yield 'Case DEFAULT overrides #4.' => [[
            'case'     => 'DEFAULT',
            'xml_path' => 'default/carriers/foobar6/active',
            'env_path' => $defaultPathWithDigitInGroup,
            'value'    => '1',
        ]];
        yield 'Case DEFAULT overrides #5.' => [[
            'case'     => 'DEFAULT',
            'xml_path' => 'default/foo2/bar/name',
            'env_path' => $defaultPathWithDigitInSection,
            'value'    => 'baz',
        ]];
        yield 'Case STORE overrides #1.' => [[
            'case'     => 'STORE',
            'xml_path' => self::XML_PATH_STORE,
            'env_path' => $storePath,
            'value'    => 'store_new_value',
        ]];
        yield 'Case STORE overrides #2.' => [[
            'case'     => 'STORE',
            'xml_path' => 'stores/german-at/general/store_information/name',
            'env_path' => $storeWithDashPath,
            'value'    => 'store_new_value',
        ]];
        yield 'Case STORE overrides #3.' => [[
            'case'     => 'STORE',
            'xml_path' => 'stores/german_ch/general/store_information/name',
            'env_path' => $storeWithUnderscorePath,
            'value'    => 'store_new_value',
        ]];
        yield 'Case WEBSITE overrides #1.' => [[
            'case'     => 'WEBSITE',
            'xml_path' => self::XML_PATH_WEBSITE,
            'env_path' => $websitePath,
            'value'    => 'website_new_value',
        ]];
    }

    /**
     * @group Helper
     */
    public function testOverrideIsAppliedWhenFirstCalledBeforeStoresAreInitialized(): void
    {
        $app = Mage::app();
        $storesProperty = new ReflectionProperty($app, '_stores');
        $stores = $storesProperty->getValue($app);

        /** @var Mage_Core_Helper_EnvironmentConfigLoader $loader */
        $loader = Mage::helper('core/environmentConfigLoader');
        /** @phpstan-ignore method.internal */
        $loader->setEnvStore([
            'OPENMAGE_CONFIG_OVERRIDE_ALLOWED' => 1,
            'OPENMAGE_CONFIG__DEFAULT__TESTS__ENV_LOADER__BEFORE_INIT_STORES' => 'env_value',
        ]);

        try {
            // Same state as a cold cache: Mage_Core_Model_Config::init() runs before Mage_Core_Model_App::_initStores()
            $storesProperty->setValue($app, []);
            try {
                $loader->overrideEnvironment($app->getConfig());
            } finally {
                $storesProperty->setValue($app, $stores);
            }

            self::assertSame('env_value', Mage::getStoreConfig('tests/env_loader/before_init_stores', 'german'));
        } finally {
            /** @phpstan-ignore method.internal */
            $loader->setEnvStore([]);
            $app->reinitStores();
        }
    }

    /**
     * @group Helper
     */
    public function testOverrideIsAppliedToCachedAndDerivedValuesAfterReinitStores(): void
    {
        /** @var Mage_Core_Helper_EnvironmentConfigLoader $loader */
        $loader = Mage::helper('core/environmentConfigLoader');
        /** @phpstan-ignore method.internal */
        $loader->setEnvStore([
            'OPENMAGE_CONFIG_OVERRIDE_ALLOWED' => 1,
            'OPENMAGE_CONFIG__DEFAULT__WEB__SECURE__BASE_URL' => 'https://env.test/',
        ]);

        $configCacheWasEnabled = $this->enableConfigCache();

        try {
            Mage::app()->reinitStores();
            $store = Mage::app()->getStore('default');

            // Both paths are in the store config cache built by Mage_Core_Model_App::_initStores()
            self::assertSame('https://env.test/', $store->getConfig('web/secure/base_url'));
            self::assertSame('https://env.test/', $store->getConfig('web/secure/base_link_url'));
        } finally {
            /** @phpstan-ignore method.internal */
            $loader->setEnvStore([]);
            Mage::app()->getConfig()->reinit();
            Mage::app()->reinitStores();
            $this->restoreConfigCache($configCacheWasEnabled);
        }
    }

    /**
     * @group Helper
     */
    public function testOverrideIsAppliedAfterReinitWithoutReinitStores(): void
    {
        /** @var Mage_Core_Helper_EnvironmentConfigLoader $loader */
        $loader = Mage::helper('core/environmentConfigLoader');
        /** @phpstan-ignore method.internal */
        $loader->setEnvStore([
            'OPENMAGE_CONFIG_OVERRIDE_ALLOWED' => 1,
            'OPENMAGE_CONFIG__DEFAULT__WEB__UNSECURE__BASE_URL' => 'https://env.test/',
        ]);
        $configCacheWasEnabled = $this->enableConfigCache();

        try {
            Mage::app()->reinitStores();
            // A path outside the store config cache, read as any request does before a reinit()
            Mage::app()->getStore('default')->getConfig('general/country/default');
            Mage::app()->getConfig()->reinit();

            self::assertSame('https://env.test/', (string) Mage::app()->getConfig()->getNode('default/web/unsecure/base_url'));
            // Not read since reinitStores(): absent from the store config cache, resolved from the reloaded XML
            self::assertSame('https://env.test/', Mage::app()->getStore('default')->getConfig('web/unsecure/base_url'));
        } finally {
            /** @phpstan-ignore method.internal */
            $loader->setEnvStore([]);
            Mage::app()->getConfig()->reinit();
            Mage::app()->reinitStores();
            $this->restoreConfigCache($configCacheWasEnabled);
        }
    }

    /**
     * @group Helper
     */
    public function testDefaultOverrideIsAppliedToWebsites(): void
    {
        /** @var Mage_Core_Helper_EnvironmentConfigLoader $loader */
        $loader = Mage::helper('core/environmentConfigLoader');
        /** @phpstan-ignore method.internal */
        $loader->setEnvStore([
            'OPENMAGE_CONFIG_OVERRIDE_ALLOWED' => 1,
            'OPENMAGE_CONFIG__DEFAULT__WEB__SECURE__BASE_URL' => 'https://env.test/',
        ]);

        try {
            Mage::app()->reinitStores();

            self::assertSame('https://env.test/', Mage::app()->getWebsite('base')->getConfig('web/secure/base_url'));
        } finally {
            /** @phpstan-ignore method.internal */
            $loader->setEnvStore([]);
            Mage::app()->getConfig()->reinit();
            Mage::app()->reinitStores();
        }
    }

    /**
     * @group Helper
     */
    public function testNarrowerScopeWinsWhateverTheEnvOrder(): void
    {
        /** @var Mage_Core_Helper_EnvironmentConfigLoader $loader */
        $loader = Mage::helper('core/environmentConfigLoader');
        /** @phpstan-ignore method.internal */
        $loader->setEnvStore([
            'OPENMAGE_CONFIG_OVERRIDE_ALLOWED' => 1,
            'OPENMAGE_CONFIG__STORES__GERMAN__GENERAL__STORE_INFORMATION__NAME' => 'store',
            'OPENMAGE_CONFIG__WEBSITES__BASE__GENERAL__STORE_INFORMATION__NAME' => 'website',
            'OPENMAGE_CONFIG__DEFAULT__GENERAL__STORE_INFORMATION__NAME' => 'default',
        ]);

        try {
            Mage::app()->reinitStores();

            self::assertSame('default', (string) Mage::app()->getConfig()->getNode(self::XML_PATH_DEFAULT));
            self::assertSame('website', Mage::app()->getWebsite('base')->getConfig(self::XML_PATH_GENERAL));
            self::assertSame('website', Mage::app()->getStore('german_ch')->getConfig(self::XML_PATH_GENERAL));
            self::assertSame('store', Mage::app()->getStore('german')->getConfig(self::XML_PATH_GENERAL));
            Mage::unregister('config_env_array_german');
            self::assertSame('store', $loader->getAsArray('german')[self::XML_PATH_GENERAL]);
        } finally {
            /** @phpstan-ignore method.internal */
            $loader->setEnvStore([]);
            Mage::app()->getConfig()->reinit();
            Mage::app()->reinitStores();
        }
    }

    /**
     * @group Helper
     */
    public function testWebsiteConfigCacheIsClearedWhenOverridesAreApplied(): void
    {
        /** @var Mage_Core_Helper_EnvironmentConfigLoader $loader */
        $loader = Mage::helper('core/environmentConfigLoader');

        try {
            Mage::app()->reinitStores();
            $website = Mage::app()->getWebsite('base');
            self::assertNotSame('https://env.test/', $website->getConfig('web/unsecure/base_url'));

            /** @phpstan-ignore method.internal */
            $loader->setEnvStore([
                'OPENMAGE_CONFIG_OVERRIDE_ALLOWED' => 1,
                'OPENMAGE_CONFIG__WEBSITES__BASE__WEB__UNSECURE__BASE_URL' => 'https://env.test/',
            ]);
            Mage::app()->getConfig()->reinit();

            self::assertSame('https://env.test/', $website->getConfig('web/unsecure/base_url'));
        } finally {
            /** @phpstan-ignore method.internal */
            $loader->setEnvStore([]);
            Mage::app()->getConfig()->reinit();
            Mage::app()->reinitStores();
        }
    }

    /**
     * @dataProvider envAsArrayDataProvider
     * @group Helper
     *
     * @param array{'env_path': string, 'store': string, 'expected': array<string, int>} $config
     */
    public function testAsArray(array $config): void
    {
        // phpcs:ignore Ecg.Classes.ObjectInstantiation.DirectInstantiation
        $loader = new Mage_Core_Helper_EnvironmentConfigLoader();
        /** @phpstan-ignore method.internal */
        $loader->setEnvStore([
            'OPENMAGE_CONFIG_OVERRIDE_ALLOWED' => 1,
            $config['env_path'] => 1,
        ]);
        $store = $config['store'];
        $wantedStore = $store;
        // unregister for test
        if ($wantedStore === '') {
            $wantedStore = 'default';
        }

        Mage::unregister("config_env_array_{$wantedStore}");

        $actual = $loader->getAsArray($store);
        $expected = $config['expected'];
        self::assertSame($expected, $actual);
    }

    public static function envAsArrayDataProvider(): Generator
    {
        yield 'default' => [
            [
                'env_path'  => 'OPENMAGE_CONFIG__DEFAULT__GENERAL__STORE_INFORMATION__NAME',
                'store'  => '', // or 'default', which will be used internally, but this is how \Mage_Adminhtml_Model_Config_Data::_validate defines it
                'expected'  => [
                    self::XML_PATH_GENERAL => 1,
                ],
            ],
        ];
        yield 'store' => [
            [
                'env_path'  => 'OPENMAGE_CONFIG__STORES__GERMAN__GENERAL__STORE_INFORMATION__NAME',
                'store'  => 'german',
                'expected'  => [
                    self::XML_PATH_GENERAL => 1,
                ],
            ],
        ];
        yield 'invalidStore' => [
            [
                'env_path'  => '',
                'store'  => 'foo',
                'expected'  => [],
            ],
        ];
    }

    /**
     * @dataProvider envHasPathDataProvider
     * @group Helper
     *
     * @param array{env_path: string, xml_path: string, expected: bool} $config
     */
    public function testHasPath(array $config): void
    {
        // phpcs:ignore Ecg.Classes.ObjectInstantiation.DirectInstantiation
        $loader = new Mage_Core_Helper_EnvironmentConfigLoader();
        /** @phpstan-ignore method.internal */
        $loader->setEnvStore([
            'OPENMAGE_CONFIG_OVERRIDE_ALLOWED' => 1,
            $config['env_path'] => 1,
        ]);
        $actual = $loader->hasPath($config['xml_path']);
        $expected = $config['expected'];
        self::assertSame($expected, $actual);
    }

    public static function envHasPathDataProvider(): Generator
    {
        yield 'hasPath default' => [
            [
                'env_path'  => 'OPENMAGE_CONFIG__DEFAULT__GENERAL__STORE_INFORMATION__NAME',
                'xml_path'  => 'default/general/store_information/name',
                'expected'  => true,
            ],
        ];
        yield 'hasPath store' => [
            [
                'env_path'  => 'OPENMAGE_CONFIG__STORES__GERMAN__GENERAL__STORE_INFORMATION__NAME',
                'xml_path'  => 'stores/german/general/store_information/name',
                'expected'  => true,
            ],
        ];
        yield 'hasNotPath' => [
            [
                'env_path'  => 'OPENMAGE_CONFIG__DEFAULT__GENERAL__STORE_INFORMATION__NAME',
                'xml_path'  => 'foo/foo/foo',
                'expected'  => false,
            ],
        ];
    }

    /**
     * @dataProvider envDoesNotOverrideOnWrongConfigKeysDataProvider
     * @group Helper
     *
     * @param array<string, string> $config
     */
    public function testEnvDoesNotOverrideForInvalidConfigKeys(array $config): void
    {
        $xmlStruct = $this->getTestXml();

        $xmlDefault = new Varien_Simplexml_Config();
        $xmlDefault->loadString($xmlStruct);

        $xml = new Varien_Simplexml_Config();
        $xml->loadString($xmlStruct);

        $defaultValue = 'test_default';
        $actual = (string) $xml->getNode(self::XML_PATH_DEFAULT);
        self::assertSame($defaultValue, $actual);
        $defaultWebsiteValue = 'test_website';
        $actual = (string) $xml->getNode(self::XML_PATH_WEBSITE);
        self::assertSame($defaultWebsiteValue, $actual);
        $defaultStoreValue = 'test_store';
        $actual = (string) $xml->getNode(self::XML_PATH_STORE);
        self::assertSame($defaultStoreValue, $actual);

        $loader = new Mage_Core_Helper_EnvironmentConfigLoader();
        /** @phpstan-ignore method.internal */
        $loader->setEnvStore([
            'OPENMAGE_CONFIG_OVERRIDE_ALLOWED' => 1,
            $config['path'] => $config['value'],
        ]);
        $loader->overrideEnvironment($xml);

        $valueAfterCheck = '';
        switch ($config['case']) {
            case 'DEFAULT':
                $valueAfterCheck = $xml->getNode(self::XML_PATH_DEFAULT);
                break;
            case 'STORE':
                $valueAfterCheck = $xml->getNode(self::XML_PATH_STORE);
                break;
            case 'WEBSITE':
                $valueAfterCheck = $xml->getNode(self::XML_PATH_WEBSITE);
                break;
        }

        // assert
        self::assertStringNotContainsString((string) $valueAfterCheck, 'value_will_not_be_changed', 'Default value was wrongfully overridden.');
    }

    public static function envDoesNotOverrideOnWrongConfigKeysDataProvider(): Generator
    {
        $defaultPath = 'OPENMAGE_CONFIG__DEFAULT__GENERAL__ST';
        $websitePath = 'OPENMAGE_CONFIG__WEBSITES__BASE__GENERAL__ST';
        $storePath = 'OPENMAGE_CONFIG__STORES__GERMAN__GENERAL__ST';

        yield 'Case DEFAULT with ' . $defaultPath . ' will not override.' => [[
            'case'  => 'DEFAULT',
            'path'  => $defaultPath,
            'value' => 'default_value_will_not_be_changed',
        ]];
        yield 'Case WEBSITE with ' . $websitePath . ' will not override.' => [[
            'case'  => 'WEBSITE',
            'path'  => $storePath,
            'value' => 'website_value_will_not_be_changed',
        ]];
        yield 'Case STORE with ' . $storePath . ' will not override.' => [[
            'case'  => 'STORE',
            'path'  => $storePath,
            'value' => 'store_value_will_not_be_changed',
        ]];
    }

    public function getTestXml(): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8" ?>
<config>
    <default>
        <general>
            <store_information>
                    <name>test_default</name>
            </store_information>
            <foo-bar>
                    <name>test_default</name>
            </foo-bar>
            <foo_bar>
                    <name>test_default</name>
            </foo_bar>
        </general>
    </default>

    <websites>
        <base>
            <general>
                <store_information>
                        <name>test_website</name>
                </store_information>
            </general>
        </base>
        <base_ch>
            <general>
                <store_information>
                        <name>test_website</name>
                </store_information>
            </general>
        </base_ch>
    </websites>
    <stores>
        <german>
            <general>
                <store_information>
                        <name>test_store</name>
                </store_information>
            </general>
        </german>
        <german-at>
            <general>
                <store_information>
                        <name>test_store</name>
                </store_information>
            </general>
        </german-at>
        <german_ch>
            <general>
                <store_information>
                        <name>test_store</name>
                </store_information>
            </general>
        </german_ch>
    </stores>
</config>
XML;
    }

    /**
     * @return array<string, int>
     */
    private static function bootstrapTestStore(string $websiteCode, string $storeCode): array
    {
        $website = Mage::getModel('core/website')->load($websiteCode, 'code');
        if (!$website->getId()) {
            $website->setCode($websiteCode)
                ->setName(ucfirst($websiteCode) . ' Website')
                ->save();
        }

        $storeGroup = Mage::getModel('core/store_group')
            ->getCollection()
            ->addFieldToFilter('website_id', $website->getId())
            ->getFirstItem();

        $store = Mage::getModel('core/store')->load($storeCode, 'code');
        if (!$store->getId()) {
            $store->setCode($storeCode)
                ->setWebsiteId((int) $website->getId())
                ->setGroupId((int) $storeGroup->getId())
                ->setName(ucfirst($storeCode) . ' Store -- ENVTEST')
                ->setIsActive(1)
                ->save();
        }

        Mage::app()->cleanCache();
        Mage::app()->reinitStores();
        return [
            'website_id' => (int) $website->getId(),
            'store_group_id' => (int) $storeGroup->getId(),
            'store_id' => (int) $store->getId(),
        ];
    }

    /**
     * Mage_Core_Model_Store::initConfigCache() only fills the store config cache when the config cache is enabled.
     */
    private function enableConfigCache(): bool
    {
        $cache = Mage::app()->getCacheInstance();
        $wasEnabled = (bool) $cache->canUse('config');
        $cache->unbanUse('config');

        return $wasEnabled;
    }

    private function restoreConfigCache(bool $wasEnabled): void
    {
        if (!$wasEnabled) {
            Mage::app()->getCacheInstance()->banUse('config');
        }
    }

    private static function cleanupTestWebsite(string $websiteCode): void
    {
        Mage::unregister('isSecureArea');
        Mage::register('isSecureArea', true);
        $website = Mage::getModel('core/website')->load($websiteCode, 'code');
        $stores = Mage::getModel('core/store')
            ->getCollection()
            ->addFieldToFilter('website_id', $website->getId())
            ->addFieldToFilter('code', [
                'in' => self::ENV_TEST_STORES,
            ]);
        foreach ($stores as $store) {
            $store->delete();
        }

        Mage::unregister('isSecureArea');
        Mage::app()->cleanCache();
        Mage::app()->reinitStores();
    }
}
