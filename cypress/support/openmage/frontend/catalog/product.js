const test = cy.openmage.test.frontend.catalog.product;

/**
 * Selectors for the product page
 * @type {{url: string, _qty: string, _buttonAddToCart: string, _linkWishlist: string}}
 */
test.config = {
    url: cy.openmage.test.frontend.homepage._url + 'men/shirts/plaid-cotton-shirt-476.html',
    _qty: '#product_addtocart_form #qty',
    _buttonAddToCart: '#product_addtocart_form .add-to-cart-buttons button.btn-cart',
    _linkWishlist: '.product-view .add-to-links a.link-wishlist',
}
