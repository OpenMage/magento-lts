const test = cy.openmage.test.frontend.sales.guest;

/**
 * Selectors for the "Orders and Returns" form for guests
 * @type {{}}
 */
test.config = {
    url: '/sales/guest/form/',
    title: 'Orders and Returns',
    _title: '.page-title h1',
    _buttonSubmit: '#oar_widget_orders_and_returns_form button[type="submit"]',
    __fields: {
        orderId: { _: '#oar_order_id' },
        lastname: { _: '#oar_billing_lastname' },
        findBy: { _: '#quick_search_type_id' },
        email: { _: '#oar_email' },
    },
}
