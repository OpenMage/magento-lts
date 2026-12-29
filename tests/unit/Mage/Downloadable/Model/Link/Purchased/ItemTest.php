<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Downloadable\Model\Link\Purchased;

use Mage_Downloadable_Model_Link_Purchased_Item as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Downloadable\Model\Link\Purchased\ItemTrait;
use ReflectionMethod;

/**
 * The link hash is the only secret in a shareable link's download URL, so it must be random rather than
 * derived from the purchase time and sequential ids.
 */
final class ItemTest extends OpenMageTest
{
    use ItemTrait;

    private const HASH_PATTERN = '/^[0-9a-f]{64}$/';

    public function testGenerateLinkHashIsRandom(): void
    {
        $subject = new Subject();
        $hashes = [];
        for ($i = 0; $i < 20; $i++) {
            $hash = $subject->generateLinkHash();
            self::assertMatchesRegularExpression(self::HASH_PATTERN, $hash);
            $hashes[] = $hash;
        }

        self::assertCount(20, array_unique($hashes));
    }

    public function testSaveAssignsRandomHashWhenItemHasNone(): void
    {
        $first = (new Subject())->setOrderItemId(7)->setPurchasedId(3);
        $second = (new Subject())->setOrderItemId(7)->setPurchasedId(3);

        $this->callBeforeSave($first);
        $this->callBeforeSave($second);

        self::assertMatchesRegularExpression(self::HASH_PATTERN, (string) $first->getLinkHash());
        self::assertMatchesRegularExpression(self::HASH_PATTERN, (string) $second->getLinkHash());
        self::assertNotSame($first->getLinkHash(), $second->getLinkHash());
    }

    public function testSaveKeepsExistingHashSoSentLinksKeepWorking(): void
    {
        $legacyHash = 'MC4xMjM0NTYwMCAxNzAwMDAwMDAwMTIz';
        $subject = (new Subject())->setOrderItemId(7)->setLinkHash($legacyHash);

        $this->callBeforeSave($subject);

        self::assertSame($legacyHash, $subject->getLinkHash());
    }

    /**
     * An existing item saved without its link_hash loaded must not get a new hash: the update would replace the
     * stored one and break the download links already sent.
     */
    public function testSaveLeavesTheHashOfAnExistingItemAlone(): void
    {
        $subject = (new Subject())->setId(11)->setOrderItemId(7)->setStatus('available');

        $this->callBeforeSave($subject);

        self::assertFalse($subject->hasData('link_hash'));
    }

    private function callBeforeSave(Subject $subject): void
    {
        (new ReflectionMethod($subject, '_beforeSave'))->invoke($subject);
    }
}
