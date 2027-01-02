const test = cy.openmage.test.backend.sales.order.config;
const frontend = cy.openmage.frontend;
const tools = cy.openmage.tools;
const validation = cy.openmage.validation;

const product = frontend.products.simple;

const clickButton = (title) => {
    tools.click(`${test._button}[title="${title}"]`, `Clicking on "${title}"`);
};

describe('Checks the order workflow from the storefront to the admin', () => {
    it('invoices, ships and refunds a storefront order', () => {
        const email = cy.openmage.utils.generateRandomEmail();

        frontend.cart.add(product);
        frontend.checkout.start();
        frontend.checkout.method('guest');
        frontend.checkout.billing(frontend.address, { email });
        frontend.checkout.shippingMethod('flatrate_flatrate');
        frontend.checkout.payment('cashondelivery');

        frontend.checkout.placeOrder().then((orderNumber) => {
            cy.clearAllCookies();
            cy.openmage.admin.login();

            cy.log('The new order is pending and has the storefront data');
            cy.openmage.admin.goToPage(test, test.index);
            test.index.openOrder(orderNumber);
            cy.get(test._title).should('include.text', `Order # ${orderNumber}`);
            cy.get('#order_status').should('have.text', 'Pending');
            cy.get('.entry-edit').should('include.text', email);
            cy.get('.entry-edit').should('include.text', frontend.address.street1);
            cy.get('#order-items_grid, .order-tables').first().should('include.text', product.sku);

            cy.log('Invoice');
            clickButton('Invoice');
            cy.url().should('include', 'sales_order_invoice/new');
            tools.click('button[title="Submit Invoice"]', 'Submitting the invoice');
            validation.hasSuccessMessage('The invoice has been created.');
            cy.get('#order_status').should('have.text', 'Processing');

            cy.log('Shipment with a tracking number');
            clickButton('Ship');
            cy.url().should('include', 'sales_order_shipment/new');
            cy.get('#tracking_numbers_table').parent().find('button').contains('Add Tracking Number').click();
            cy.get('#trackingC1').select('custom');
            cy.get('#trackingT1').type('Cypress Freight');
            cy.get('#trackingN1').type('1Z999');
            tools.click('button[title="Submit Shipment"]', 'Submitting the shipment');
            validation.hasSuccessMessage('The shipment has been created.');
            cy.get('#order_status').should('have.text', 'Complete');

            cy.log('Refund');
            clickButton('Credit Memo');
            cy.url().should('include', 'sales_order_creditmemo/new');
            tools.click('button[title="Refund Offline"]', 'Submitting the credit memo');
            validation.hasSuccessMessage('The credit memo has been created.');
            cy.get('#order_status').should('have.text', 'Closed');

            cy.log('The order shows the documents on its tabs');
            cy.get('#sales_order_view_tabs_order_invoices').click();
            cy.get('#order_invoices_table tbody tr').should('have.length', 1);
            cy.get('#sales_order_view_tabs_order_shipments').click();
            cy.get('#order_shipments_table tbody tr').should('have.length', 1);
            cy.get('#sales_order_view_tabs_order_creditmemos').click();
            cy.get('#order_creditmemos_table tbody tr').should('have.length', 1);
        });
    });
});
