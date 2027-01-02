const base = cy.openmage.test.backend.__base;
const test = cy.openmage.test.backend.sales.order;

/**
 * Configuration for "Orders" menu item
 * @type {{_: string, _nav: string, _title: string, _button: string, url: string, index: {}, view: {}}}
 */
test.config = {
    _: '#nav-admin-sales-order',
    _nav: '#nav-admin-sales',
    _title: base._title,
    _button: base._button,
    url: 'admin/sales_order',
    index: {},
    view: {},
};

/**
 * Configuration for "Orders" page
 * @type {{__buttons: {new: string}, title: string, url: string, grid: {}}}
 */
test.config.index = {
    title: 'Orders',
    url: test.config.url,
    grid: {...base.__grid, ...{ sort: { order: 'created_at', dir: 'desc' } }},
    _filterOrderNumber: '#sales_order_grid_filter_real_order_id',
    /**
     * Filters the grid by order number and opens the order
     * @param {string} orderNumber
     */
    openOrder: (orderNumber) => {
        cy.get(test.config.index._filterOrderNumber).clear().type(orderNumber + '{enter}');
        cy.get(test.config.index.grid._table + ' tbody tr').should('have.length', 1);
        cy.openmage.tools.grid.clickContains(test.config.index, orderNumber);
        cy.url().should('include', test.config.view.url);
    },
    __buttons: {
        add: {
            _: base._button + '[title="Create New Order"]',
            __class: base.__buttons.add.__class,
        },
    },
}

/**
 * Configuration for "View Order" page
 * @type {{__buttons: {back: string, reorder: string}, title: string, url: string}}
 */
test.config.view = {
    title: 'Order #',
    url: 'sales_order/view',
    // The newest sample data order; storefront specs add newer orders with other buttons
    sampleOrder: '145000004-1',
    __buttons: {
        reorder: {
            _: base._button + '[title="Reorder"]',
            __class: ['go'],
        },
        back: base.__buttons.back,
    },
}
