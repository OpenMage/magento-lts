const test = cy.openmage.test.frontend.wishlist;

/**
 * Selectors for the wishlist in the customer account
 * @type {{}}
 */
test.config = {
    url: '/wishlist/',
    title: 'My Wishlist',
    _title: '.page-title h1',
    _table: '#wishlist-table',
    _row: '#wishlist-table tbody tr',
    _productName: '.product-name a',
    _buttonAddToCart: 'button.btn-cart',
    _linkRemove: 'a.btn-remove',
    _empty: '.my-wishlist .wishlist-empty',
}
