<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Downloadable
 */

/**
 * Downloadable product type model
 *
 * @package    Mage_Downloadable
 *
 * @phpstan-type PreparedRow array{data: array<string, mixed>, type: mixed, files: mixed, sample: null|array{type: mixed, url: null|string, files: mixed}}
 */
class Mage_Downloadable_Model_Product_Type extends Mage_Catalog_Model_Product_Type_Virtual
{
    public const TYPE_DOWNLOADABLE = 'downloadable';

    /**
     * Get downloadable product links
     *
     * @param  Mage_Catalog_Model_Product     $product
     * @return Mage_Downloadable_Model_Link[]
     */
    public function getLinks($product = null)
    {
        $product = $this->getProduct($product);
        if (is_null($product->getDownloadableLinks())) {
            $_linkCollection = Mage::getModel('downloadable/link')->getCollection()
                ->addProductToFilter($product->getId())
                ->addTitleToResult($product->getStoreId())
                ->addPriceToResult($product->getStore()->getWebsiteId());
            $linksCollectionById = [];
            foreach ($_linkCollection as $link) {
                /** @var Mage_Downloadable_Model_Link $link */
                $link->setProduct($product);
                $linksCollectionById[$link->getId()] = $link;
            }

            $product->setDownloadableLinks($linksCollectionById);
        }

        return $product->getDownloadableLinks();
    }

    /**
     * Check if product has links
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return bool
     */
    public function hasLinks($product = null)
    {
        if ($this->getProduct($product)->hasData('links_exist')) {
            return $this->getProduct($product)->getDataByKey('links_exist');
        }

        return count($this->getLinks($product)) > 0;
    }

    /**
     * Check if product has options
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return bool
     */
    #[Override]
    public function hasOptions($product = null)
    {
        //return true;
        if ($this->getProduct($product)->getLinksPurchasedSeparately()) {
            return true;
        }

        return parent::hasOptions($product);
    }

    /**
     * Check if product has required options
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return bool
     */
    #[Override]
    public function hasRequiredOptions($product = null)
    {
        if (parent::hasRequiredOptions($product)) {
            return true;
        }

        return $this->getProduct($product)->getLinksPurchasedSeparately();
    }

    /**
     * Check if product cannot be purchased with no links selected
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return bool
     */
    public function getLinkSelectionRequired($product = null)
    {
        return $this->getProduct($product)->getLinksPurchasedSeparately();
    }

    /**
     * Get downloadable product samples
     *
     * @param  Mage_Catalog_Model_Product                         $product
     * @return Mage_Downloadable_Model_Resource_Sample_Collection
     */
    public function getSamples($product = null)
    {
        $product = $this->getProduct($product);
        if (is_null($product->getDownloadableSamples())) {
            $_sampleCollection = Mage::getModel('downloadable/sample')->getCollection()
                ->addProductToFilter($product->getId())
                ->addTitleToResult($product->getStoreId());
            $product->setDownloadableSamples($_sampleCollection);
        }

        return $product->getDownloadableSamples();
    }

    /**
     * Check if product has samples
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return bool
     */
    public function hasSamples($product = null)
    {
        return count($this->getSamples($product)) > 0;
    }

    /**
     * Save Product downloadable information (links and samples)
     *
     * All rows are prepared and checked before any link or sample is saved or deleted, see _prepareRows()
     * and _checkRowIds().
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return $this
     * @throws Mage_Core_Exception
     */
    #[Override]
    public function save($product = null)
    {
        parent::save($product);

        $product = $this->getProduct($product);
        $data = $product->getDownloadableData();
        if (!is_array($data) || $data === []) {
            return $this;
        }

        $samples = isset($data['sample']) ? $this->_prepareRows($data['sample'], 'sample') : null;
        $links = isset($data['link']) ? $this->_prepareRows($data['link'], 'link') : null;
        if ($samples !== null) {
            $this->_checkRowIds($product, $samples, 'sample');
        }

        if ($links !== null) {
            $this->_checkRowIds($product, $links, 'link');
        }

        if ($samples !== null) {
            foreach ($samples['save'] as $row) {
                $sampleModel = Mage::getModel('downloadable/sample');
                $sampleModel->setData($row['data'])
                    ->setSampleType($row['type'])
                    ->setProductId($product->getId())
                    ->setStoreId($product->getStoreId());

                if ($sampleModel->getSampleType() == Mage_Downloadable_Helper_Download::LINK_TYPE_FILE) {
                    $sampleFileName = Mage::helper('downloadable/file')->moveFileFromTmp(
                        Mage_Downloadable_Model_Sample::getBaseTmpPath(),
                        Mage_Downloadable_Model_Sample::getBasePath(),
                        $row['files'],
                    );
                    $sampleModel->setSampleFile($sampleFileName);
                }

                $sampleModel->save();
            }

            if ($samples['delete'] !== []) {
                Mage::getResourceModel('downloadable/sample')->deleteItems($samples['delete']);
            }
        }

        if ($links !== null) {
            foreach ($links['save'] as $row) {
                $linkModel = Mage::getModel('downloadable/link')
                    ->setData($row['data'])
                    ->setLinkType($row['type'])
                    ->setProductId($product->getId())
                    ->setStoreId($product->getStoreId())
                    ->setWebsiteId($product->getStore()->getWebsiteId())
                    ->setProductWebsiteIds($product->getWebsiteIds());
                if ($linkModel->getPrice() === null) {
                    $linkModel->setPrice(0);
                }

                if ($linkModel->getIsUnlimited()) {
                    $linkModel->setNumberOfDownloads(0);
                }

                if ($row['sample'] !== null) {
                    $linkModel->setSampleType($row['sample']['type']);
                    if ($row['sample']['url'] !== null) {
                        $linkModel->setSampleUrl($row['sample']['url']);
                    }
                }

                if ($linkModel->getLinkType() == Mage_Downloadable_Helper_Download::LINK_TYPE_FILE) {
                    $linkFileName = Mage::helper('downloadable/file')->moveFileFromTmp(
                        Mage_Downloadable_Model_Link::getBaseTmpPath(),
                        Mage_Downloadable_Model_Link::getBasePath(),
                        $row['files'],
                    );
                    $linkModel->setLinkFile($linkFileName);
                }

                if ($linkModel->getSampleType() == Mage_Downloadable_Helper_Download::LINK_TYPE_FILE) {
                    $linkSampleFileName = Mage::helper('downloadable/file')->moveFileFromTmp(
                        Mage_Downloadable_Model_Link::getBaseSampleTmpPath(),
                        Mage_Downloadable_Model_Link::getBaseSamplePath(),
                        $row['sample']['files'] ?? [],
                    );
                    $linkModel->setSampleFile($linkSampleFileName);
                }

                $linkModel->save();
            }

            if ($links['delete'] !== []) {
                Mage::getResourceModel('downloadable/link')->deleteItems($links['delete']);
            }

            if ($this->getProduct($product)->getLinksPurchasedSeparately()) {
                $this->getProduct($product)->setIsCustomOptionChanged();
            }
        }

        return $this;
    }

    /**
     * Prepare the posted link or sample rows of a product save
     *
     * Only the fields of the downloadable_product_save_link or downloadable_product_save_sample fieldset are
     * copied from a row, see _getRowFields(). The id, type and files come from their own keys, and so does a
     * link's sample, which is taken from its sample row only. The URL of a row of URL type, and the URL of a
     * link's sample of URL type, must be an http or https URL. A row is deleted when its is_delete flag is 1.
     *
     * @param  mixed                                             $rows
     * @param  'link'|'sample'                                   $rowType
     * @return array{save: list<PreparedRow>, delete: list<int>}
     * @throws Mage_Core_Exception
     */
    protected function _prepareRows($rows, $rowType)
    {
        $idKey = $rowType . '_id';
        $urlKey = $rowType . '_url';
        $result = ['save' => [], 'delete' => []];
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (!is_array($row)) {
                continue;
            }

            $id = $row[$idKey] ?? null;
            $isNew = in_array($id, [null, false, '', 0, '0'], true);
            if (!$isNew) {
                if (!is_scalar($id)) {
                    Mage::throwException(Mage::helper('downloadable')->__('Invalid downloadable link or sample ID.'));
                }

                // MySQL compares a string with the integer id column as an integer
                $id = (int) $id;
            }

            if ($this->_isRowDeleted($row)) {
                if (!$isNew) {
                    $result['delete'][] = $id;
                }

                continue;
            }

            $fields = $this->_getRowFields($row, $rowType);
            if (!$isNew) {
                $fields[$idKey] = $id;
            }

            $type = $row['type'] ?? null;
            if ($type === Mage_Downloadable_Helper_Download::LINK_TYPE_URL) {
                $this->_validateRowUrl($fields[$urlKey] ?? null);
            }

            if (isset($fields[$urlKey])) {
                $fields[$urlKey] = Mage::helper('core')->escapeUrl($fields[$urlKey]);
            }

            $sample = null;
            if ($rowType === 'link' && is_array($row['sample'] ?? null) && isset($row['sample']['type'])) {
                $sampleUrl = $row['sample']['url'] ?? null;
                if ($row['sample']['type'] === Mage_Downloadable_Helper_Download::LINK_TYPE_URL
                    && $sampleUrl !== null && $sampleUrl !== ''
                ) {
                    $this->_validateRowUrl($sampleUrl);
                    $sampleUrl = Mage::helper('core')->escapeUrl($sampleUrl);
                } else {
                    $sampleUrl = null;
                }

                $sample = [
                    'type' => $row['sample']['type'],
                    'url' => $sampleUrl,
                    'files' => Mage::helper('core')->jsonDecode($row['sample']['file'] ?? null),
                ];
            }

            $result['save'][] = [
                'data' => $fields,
                'type' => $type,
                'files' => isset($row['file']) ? Mage::helper('core')->jsonDecode($row['file']) : [],
                'sample' => $sample,
            ];
        }

        return $result;
    }

    /**
     * Refuse link or sample ids that belong to another product
     *
     * save() updates the link or sample an id names, moving it to this product, and deletes the rows marked
     * for deletion by id, so the id of another product's link or sample would change or remove it. All ids
     * are checked before anything is saved or deleted. An id that names no link or sample is left to the
     * save as before.
     *
     * @param  array{save: list<PreparedRow>, delete: list<int>} $rows    result of _prepareRows()
     * @param  'link'|'sample'                                   $rowType
     * @throws Mage_Core_Exception
     */
    protected function _checkRowIds(Mage_Catalog_Model_Product $product, array $rows, $rowType): void
    {
        $idKey = $rowType . '_id';
        $ids = $rows['delete'];
        foreach ($rows['save'] as $row) {
            if (isset($row['data'][$idKey])) {
                $ids[] = $row['data'][$idKey];
            }
        }

        if ($ids === []) {
            return;
        }

        if ($rowType === 'link') {
            /** @var Mage_Downloadable_Model_Resource_Link $resource */
            $resource = Mage::getResourceSingleton('downloadable/link');
            $owners = $resource->getProductIdsByLinkIds($ids);
        } else {
            /** @var Mage_Downloadable_Model_Resource_Sample $resource */
            $resource = Mage::getResourceSingleton('downloadable/sample');
            $owners = $resource->getProductIdsBySampleIds($ids);
        }

        $productId = (int) $product->getId();
        foreach ($owners as $id => $ownerId) {
            if ($ownerId === $productId) {
                continue;
            }

            Mage::throwException($rowType === 'link'
                ? Mage::helper('downloadable')->__('The downloadable link with ID "%s" belongs to another product.', $id)
                : Mage::helper('downloadable')->__('The downloadable sample with ID "%s" belongs to another product.', $id));
        }
    }

    /**
     * Whether a posted link or sample row is marked for deletion
     *
     * @param array<mixed> $row
     */
    protected function _isRowDeleted(array $row): bool
    {
        $flag = $row['is_delete'] ?? null;

        return is_scalar($flag) && (string) $flag === '1';
    }

    /**
     * Copy the fields a link or sample row may set from a posted row
     *
     * The fields are those of the downloadable_product_save_link or downloadable_product_save_sample fieldset
     * (aspect to_link or to_sample), so that extensions that add columns can add their fields in config.xml.
     *
     * @param  array<mixed>         $row
     * @param  'link'|'sample'      $rowType
     * @return array<string, mixed>
     */
    protected function _getRowFields(array $row, $rowType)
    {
        $result = [];
        $fields = Mage::getConfig()?->getFieldset('downloadable_product_save_' . $rowType);
        if ($fields === null) {
            return $result;
        }

        $aspect = 'to_' . $rowType;
        foreach ($fields as $code => $node) {
            $targetCode = (string) $node->$aspect;
            if ($targetCode === '') {
                continue;
            }

            if (!array_key_exists($code, $row)) {
                continue;
            }

            $result[$targetCode === '*' ? $code : $targetCode] = $row[$code];
        }

        return $result;
    }

    /**
     * Refuse a link or sample URL that is not an http or https URL with a host downloads accept
     *
     * @param  mixed               $url
     * @throws Mage_Core_Exception
     */
    protected function _validateRowUrl($url): void
    {
        if (is_string($url) && $this->getDownloadHelper()->hasRefusedHostForm($url)) {
            Mage::throwException(Mage::helper('downloadable')->__(
                'The download URL host must be an IP address or an ASCII host name. Enter internationalized domain names in their punycode (xn--) form.',
            ));
        }

        if (!$this->isValidDownloadableUrl($url)) {
            Mage::throwException(Mage::helper('downloadable')->__(
                'Please enter a valid http or https URL for each link and sample of URL type.',
            ));
        }
    }

    /**
     * Check that a link or sample URL is an http or https URL with a host in a form downloads accept
     *
     * The host rule is the one downloads apply, see Mage_Downloadable_Helper_Download::hasRefusedHostForm(),
     * so that a link that could never be downloaded is not saved.
     *
     * @param mixed $url
     */
    public function isValidDownloadableUrl($url): bool
    {
        if (!is_string($url) || $url === '') {
            return false;
        }

        /** @var Mage_Core_Helper_Validate $validator */
        $validator = Mage::helper('core/validate');
        if ($validator->validateUrl(value: $url, protocols: ['http', 'https'])->count() > 0) {
            return false;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);

        return is_string($scheme) && in_array(strtolower($scheme), ['http', 'https'], true)
            && is_string(parse_url($url, PHP_URL_HOST))
            && !$this->getDownloadHelper()->hasRefusedHostForm($url);
    }

    protected function getDownloadHelper(): Mage_Downloadable_Helper_Download
    {
        /** @var Mage_Downloadable_Helper_Download $helper */
        $helper = Mage::helper('downloadable/download');

        return $helper;
    }

    /**
     * Prepare product and its configuration to be added to some products list.
     * Perform standard preparation process and then prepare options for downloadable links.
     *
     * @param  Mage_Catalog_Model_Product $product
     * @param  string                     $processMode
     * @return array|string
     */
    #[Override]
    protected function _prepareProduct(Varien_Object $buyRequest, $product, $processMode)
    {
        $result = parent::_prepareProduct($buyRequest, $product, $processMode);

        if (is_string($result)) {
            return $result;
        }

        // if adding product from admin area we add all links to product
        $originalLinksPurchasedSeparately = null;
        if ($this->getProduct($product)->getSkipCheckRequiredOption()) {
            $originalLinksPurchasedSeparately = $this->getProduct($product)
                ->getLinksPurchasedSeparately();
            $this->getProduct($product)->setLinksPurchasedSeparately(false);
        }

        $preparedLinks = [];
        if ($this->getProduct($product)->getLinksPurchasedSeparately()) {
            if ($links = $buyRequest->getLinks()) {
                foreach ($this->getLinks($product) as $link) {
                    if (in_array($link->getId(), $links)) {
                        $preparedLinks[] = $link->getId();
                    }
                }
            }
        } else {
            foreach ($this->getLinks($product) as $link) {
                $preparedLinks[] = $link->getId();
            }
        }

        if ($originalLinksPurchasedSeparately !== null) {
            $this->getProduct($product)
                ->setLinksPurchasedSeparately($originalLinksPurchasedSeparately);
        }

        if ($preparedLinks) {
            $this->getProduct($product)->addCustomOption('downloadable_link_ids', implode(',', $preparedLinks));
            return $result;
        }

        if ($this->getLinkSelectionRequired($product) && $this->_isStrictProcessMode($processMode)) {
            return Mage::helper('downloadable')->__('Please specify product link(s).');
        }

        return $result;
    }

    /**
     * Check if product can be bought
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return $this
     * @throws Mage_Core_Exception
     */
    #[Override]
    public function checkProductBuyState($product = null)
    {
        parent::checkProductBuyState($product);
        $product = $this->getProduct($product);
        $option = $product->getCustomOption('info_buyRequest');
        if ($option instanceof Mage_Sales_Model_Quote_Item_Option) {
            $buyRequest = new Varien_Object(unserialize($option->getValue(), ['allowed_classes' => false]));
            if (!$buyRequest->hasLinks()) {
                if (!$product->getLinksPurchasedSeparately()) {
                    $allLinksIds = Mage::getModel('downloadable/link')
                        ->getCollection()
                        ->addProductToFilter($product->getId())
                        ->getAllIds();
                    $buyRequest->setLinks($allLinksIds);
                    $product->addCustomOption('info_buyRequest', serialize($buyRequest->getData()));
                } else {
                    Mage::throwException(
                        Mage::helper('downloadable')->__('Please specify product link(s).'),
                    );
                }
            }
        }

        return $this;
    }

    /**
     * Prepare additional options/information for order item which will be
     * created from this product
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return array
     */
    #[Override]
    public function getOrderOptions($product = null)
    {
        $options = parent::getOrderOptions($product);
        if ($linkIds = $this->getProduct($product)->getCustomOption('downloadable_link_ids')) {
            $linkOptions = [];
            $links = $this->getLinks($product);
            foreach (explode(',', $linkIds->getValue()) as $linkId) {
                if (isset($links[$linkId])) {
                    $linkOptions[] = $linkId;
                }
            }

            $options = array_merge($options, ['links' => $linkOptions]);
        }

        return array_merge($options, [
            'is_downloadable' => true,
            'real_product_type' => self::TYPE_DOWNLOADABLE,
        ]);
    }

    /**
     * Setting flag if dowenloadable product can be or not in complex product
     * based on link can be purchased separately or not
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return $this
     */
    #[Override]
    public function beforeSave($product = null)
    {
        parent::beforeSave($product);
        if ($this->getLinkSelectionRequired($product)) {
            $this->getProduct($product)->setTypeHasRequiredOptions(true);
        } else {
            $this->getProduct($product)->setTypeHasRequiredOptions(false);
        }

        // Update links_exist attribute value
        $linksExist = false;
        if (($data = $product->getDownloadableData()) && isset($data['link'])) {
            foreach ($data['link'] as $linkItem) {
                if (!isset($linkItem['is_delete']) || !$linkItem['is_delete']) {
                    $linksExist = true;
                    break;
                }
            }
        }

        $this->getProduct($product)->setTypeHasOptions($linksExist);
        $this->getProduct($product)->setLinksExist($linksExist);
        return $this;
    }

    /**
     * Retrieve additional searchable data from type instance
     * Using based on product id and store_id data
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return array
     */
    #[Override]
    public function getSearchableData($product = null)
    {
        $searchData = parent::getSearchableData($product);
        $product = $this->getProduct($product);

        $linkSearchData = Mage::getSingleton('downloadable/link')
            ->getSearchableData($product->getId(), $product->getStoreId());
        if ($linkSearchData) {
            $searchData = array_merge($searchData, $linkSearchData);
        }

        $sampleSearchData = Mage::getSingleton('downloadable/sample')
            ->getSearchableData($product->getId(), $product->getStoreId());
        if ($sampleSearchData) {
            return array_merge($searchData, $sampleSearchData);
        }

        return $searchData;
    }

    /**
     * Check is product available for sale
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return bool
     */
    #[Override]
    public function isSalable($product = null)
    {
        return $this->hasLinks($product) && parent::isSalable($product);
    }

    /**
     * Prepare selected options for downloadable product
     *
     * @inheritDoc
     * @return array<string, string[]>
     */
    #[Override]
    public function processBuyRequest($product, $buyRequest)
    {
        /** @var null|string[] $links */
        $links = $buyRequest->getLinks();
        $links = (is_array($links)) ? array_filter($links, fn(mixed $value) => (int) $value !== 0) : [];

        return ['links' => $links];
    }

    /**
     * Check if downloadable product has links and they can be purchased separately
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return bool
     */
    #[Override]
    public function canConfigure($product = null)
    {
        return $this->hasLinks($product) && $this->getProduct($product)->getLinksPurchasedSeparately();
    }
}
