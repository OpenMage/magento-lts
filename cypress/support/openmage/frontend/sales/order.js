const test = cy.openmage.test.frontend.sales.order;

/**
 * Selectors for "My Orders" and the order view in the customer account
 * @type {{}}
 */
test.config = {
    url: '/sales/order/history/',
    title: 'My Orders',
    _title: '.page-title h1',
    _table: '#my-orders-table',
    _linkView: '#my-orders-table td.view a:contains("View Order")',
    view: {
        url: '/sales/order/view/',
        _title: '.page-title h1',
        _items: '#my-orders-table',
        _totalsRows: '#my-orders-table tfoot tr',
        _buttonReorder: '.col-main button.link-reorder',
    },
}
