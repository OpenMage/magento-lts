const test = cy.openmage.test.frontend.checkout.cart;

/**
 * Selectors for the shopping cart page
 * @type {{}}
 */
test.config = {
    url: '/checkout/cart/',
    title: 'Shopping Cart',
    emptyTitle: 'Shopping Cart is Empty',
    _title: '.page-title h1',
    _table: '#shopping-cart-table',
    _row: '#shopping-cart-table tbody tr',
    _productName: '.product-cart-info .product-name a',
    _qty: 'input.qty',
    _rowSubtotal: 'td.product-cart-total .cart-price',
    _itemOptions: '.item-options',
    _buttonUpdate: '.cart-footer-actions button.btn-update',
    _buttonEmpty: '#empty_cart_button',
    _buttonRemove: 'td.product-cart-remove .btn-remove',
    _buttonCheckout: '.cart-totals .checkout-types button.btn-checkout',
    _totals: '#shopping-cart-totals-table',
    _totalsRows: '#shopping-cart-totals-table tr',
    coupon: {
        _code: '#coupon_code',
        _buttonApply: '#discount-coupon-form button[title="Apply"]',
        _buttonCancel: '#discount-coupon-form button.cancel-coupon',
    },
    minicart: {
        _count: '.header-minicart .skip-cart .count',
    },
}
