<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Wishlist
 */

/**
 * Wishlist shared items controllers
 *
 * Adding a shared wishlist's items to the visitor's cart (cartAction(), allcartAction()) requires the visitor's
 * form key, which protects these actions against cross-site requests. It is accepted from the POST body as well as
 * from the URL, because the shared wishlist page embeds it in its "Add to Cart" and "Add All to Cart" URLs, which
 * the stock templates open with a GET. A request without a valid form key, such as a link in a wishlist sharing
 * email sent before the email linked to the shared wishlist page, is sent to the shared wishlist page instead, where
 * the visitor can add the items.
 *
 * @package    Mage_Wishlist
 */
class Mage_Wishlist_SharedController extends Mage_Wishlist_Controller_Abstract
{
    /**
     * Retrieve wishlist instance by requested code
     *
     * @return false|Mage_Wishlist_Model_Wishlist
     * @throws Mage_Core_Exception
     */
    protected function _getWishlist()
    {
        $code     = (string) $this->getRequest()->getParam('code');
        if (empty($code)) {
            return false;
        }

        $wishlist = Mage::getModel('wishlist/wishlist')->loadByCode($code);
        if (!$wishlist->getId()) {
            return false;
        }

        Mage::getSingleton('checkout/session')->setSharedWishlist($code);

        return $wishlist;
    }

    /**
     * Shared wishlist view page
     *
     * @return void
     * @throws Mage_Core_Exception
     * @throws Mage_Core_Model_Store_Exception
     */
    public function indexAction()
    {
        $wishlist   = $this->_getWishlist();
        /** @var Mage_Customer_Model_Session $customerSession */
        $customerSession = Mage::getSingleton('customer/session');
        // A persistent shopping cart sets a customer ID without a login, so it must not make the visitor the owner
        $customerId = $customerSession->getLoggedInCustomerId();

        if ($wishlist && $wishlist->getCustomerId() && $wishlist->getCustomerId() == $customerId) {
            $this->_redirectUrl(Mage::helper('wishlist')->getListUrl($wishlist->getId()));
            return;
        }

        Mage::register('shared_wishlist', $wishlist);

        $this->loadLayout();
        $this->_initLayoutMessages('checkout/session');
        $this->_initLayoutMessages('wishlist/session');
        $this->renderLayout();
    }

    /**
     * Add shared wishlist item to shopping cart
     *
     * If Product has required options - redirect
     * to product view page with message about needed defined required options
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function cartAction()
    {
        if (!$this->_validateFormKey()) {
            $this->redirectToSharedWishlist();
            return $this;
        }

        $itemId = (int) $this->getRequest()->getParam('item');
        $code = $this->getRequest()->getParam('code');

        /** @var Mage_Wishlist_Model_Item $item */
        $item = Mage::getModel('wishlist/item')->load($itemId);
        $wishlist = Mage::getModel('wishlist/wishlist')->loadByCode($code);

        if (!$item->getId() || !$wishlist->getId() || (int) $item->getWishlistId() !== (int) $wishlist->getId()) {
            return $this->_forward('noRoute');
        }

        $redirectUrl = Mage::getUrl('*/*/index', ['code' => $code]);

        /** @var Mage_Wishlist_Model_Session $session */
        $session    = Mage::getSingleton('wishlist/session');
        $cart       = Mage::getSingleton('checkout/cart');

        try {
            $options = Mage::getModel('wishlist/item_option')->getCollection()
                    ->addItemFilter([$itemId]);
            $item->setOptions($options->getOptionsByItem($itemId));

            $item->addToCart($cart);
            $cart->save()->getQuote()->collectTotals();

            if (Mage::helper('checkout/cart')->getShouldRedirectToCart()) {
                $redirectUrl = Mage::helper('checkout/cart')->getCartUrl();
            }
        } catch (Mage_Core_Exception $mageCoreException) {
            if ($mageCoreException->getCode() == Mage_Wishlist_Model_Item::EXCEPTION_CODE_NOT_SALABLE) {
                $session->addError(Mage::helper('wishlist')->__('This product(s) is currently out of stock'));
            } elseif ($mageCoreException->getCode() == Mage_Wishlist_Model_Item::EXCEPTION_CODE_NOT_SPECIFIED_PRODUCT) {
                if (!$wishlist->getItemsCount()) {
                    $redirectUrl = Mage::helper('checkout/cart')->getCartUrl();
                    $session = Mage::getSingleton('catalog/session');
                }

                $message = Mage::helper('wishlist')->__('Cannot add the selected product to shopping cart because the product was removed from the wishlist');
                $session->addNotice($message);
            } else {
                Mage::getSingleton('catalog/session')->addNotice($mageCoreException->getMessage());
                $redirectUrl = $item->getProductUrl();
            }
        } catch (Exception $exception) {
            $session->addException($exception, Mage::helper('wishlist')->__('Cannot add item to shopping cart'));
        }

        return $this->_redirectUrl($redirectUrl);
    }

    /**
     * Add all items of a shared wishlist to shopping cart
     *
     * Without a valid form key the visitor is sent to the shared wishlist page instead.
     *
     * @return void
     * @throws Mage_Core_Exception
     * @throws Mage_Core_Model_Store_Exception
     * @throws Throwable
     */
    #[Override]
    public function allcartAction()
    {
        if (!$this->_validateFormKey()) {
            $this->redirectToSharedWishlist();
            return;
        }

        parent::allcartAction();
    }

    /**
     * Send the visitor to the requested shared wishlist's page without adding anything to the cart
     *
     * A code that names no shared wishlist is not found.
     *
     * @throws Mage_Core_Exception
     */
    protected function redirectToSharedWishlist(): void
    {
        $wishlist = $this->_getWishlist();
        if ($wishlist === false) {
            $this->_forward('noRoute');
            return;
        }

        /** @var Mage_Wishlist_Helper_Data $helper */
        $helper = Mage::helper('wishlist');
        Mage::getSingleton('wishlist/session')->addNotice(
            $helper->__('Review this wishlist and add the items you want to your shopping cart.'),
        );

        $this->_redirectUrl($helper->getSharedWishlistUrl($wishlist));
    }
}
