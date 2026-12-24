const test = cy.openmage.test.frontend.checkout.onepage.config;
const cart = cy.openmage.test.frontend.checkout.cart.config;
const guest = cy.openmage.test.frontend.sales.guest.config;
const orders = cy.openmage.test.frontend.sales.order.config;
const success = cy.openmage.test.frontend.checkout.success.config;
const frontend = cy.openmage.frontend;
const validation = cy.openmage.validation;

const product = frontend.products.simple;
const address = frontend.address;

describe('Checks onepage checkout', () => {
    it('places an order as a guest and finds it with "Orders and Returns"', () => {
        const email = cy.openmage.utils.generateRandomEmail();
        const qty = 2;
        // The sample data taxes goods at 8.25% for customers who aren't logged in, and doesn't tax shipping
        const totals = {
            subtotal: frontend.price(qty * product.price),
            shipping: frontend.price(qty * frontend.flatRatePerItem),
            tax: '$5.78',
            grandTotal: '$85.78',
        };

        frontend.cart.add(product, qty);
        frontend.checkout.start();
        frontend.checkout.method('guest');

        cy.log('Billing step: required fields are validated before the request');
        cy.get(test.billing._buttonContinue).click();
        cy.get('#advice-required-entry-billing\\:firstname').should('include.text', validation.requiredEntry.error);
        cy.get('#advice-required-entry-billing\\:email').should('include.text', validation.requiredEntry.error);

        frontend.checkout.billing(address, { email });
        cy.get(test.shippingMethod._methods).should('include.text', 'Flat Rate');
        frontend.checkout.shippingMethod('flatrate_flatrate');
        frontend.checkout.payment('cashondelivery');

        cy.log('Review step lists the product and the totals');
        cy.get(test.review._table).should('include.text', product.name);
        frontend.checkout.assertTotals(test.review._totalsRows, totals);

        frontend.checkout.placeOrder().then((orderNumber) => {
            cy.log('The cart is empty after the order');
            cy.visit(cart.url);
            cy.get(cart._title).should('include.text', cart.emptyTitle);

            const lookup = (lastname) => {
                cy.visit(guest.url);
                cy.get(guest._title).should('include.text', guest.title);
                cy.get(guest.__fields.orderId._).clear().type(orderNumber);
                cy.get(guest.__fields.lastname._).clear().type(lastname);
                cy.get(guest.__fields.findBy._).select('email');
                cy.get(guest.__fields.email._).clear().type(email);
                cy.get(guest._buttonSubmit).click();
            };

            cy.log('The guest finds the order by number, last name and email');
            lookup(address.lastname);
            cy.url().should('include', '/sales/guest/view/');
            cy.get(orders.view._title).should('include.text', `Order #${orderNumber}`);
            cy.get(orders.view._items).should('include.text', product.name);
            frontend.checkout.assertTotals(orders.view._totalsRows, totals);

            // Keep these last: a failed lookup blocks every lookup from the same IP for
            // system/rate_limit/timeframe seconds (30 by default), so rerunning this spec
            // within 30 seconds fails the successful lookup above
            cy.log('The right order number and email with the wrong last name are rejected');
            lookup('NoSuchLastname');
            validation.hasErrorMessage('Entered data is incorrect. Please try again.');
            cy.url().should('not.include', '/sales/guest/view/');

            cy.log('Right after a failed lookup, even the correct details are refused');
            lookup(address.lastname);
            validation.hasErrorMessage('Too Soon: You are trying to perform this operation too frequently.');
            cy.url().should('not.include', '/sales/guest/view/');
        });
    });

    it('creates an account while placing an order and lists it in "My Orders"', () => {
        const customer = frontend.customer.build({ firstname: 'Jane', lastname: 'Roe' });
        const registerAddress = { ...address, firstname: customer.firstname, lastname: customer.lastname };

        frontend.cart.add(product);
        frontend.checkout.start();
        frontend.checkout.method('register');
        frontend.checkout.billing(registerAddress, customer);
        frontend.checkout.shippingMethod('flatrate_flatrate');
        frontend.checkout.payment('cashondelivery');

        frontend.checkout.placeOrder().then((orderNumber) => {
            frontend.customer.assertLoggedIn();

            cy.visit(orders.url);
            cy.get(orders._title).should('include.text', orders.title);
            cy.get(orders._table).should('include.text', orderNumber);
            cy.get(orders._linkView).first().click();
            cy.get(orders.view._title).should('include.text', `Order #${orderNumber}`);
            cy.get(orders.view._items).should('include.text', product.name);

            cy.log('The checkout address was saved to the address book');
            cy.visit(cy.openmage.test.frontend.customer.address.config.url);
            cy.get('.addresses-primary').should('include.text', address.street1);
        });
    });

    it('logs in during checkout, uses the saved address and reorders', () => {
        const customer = frontend.customer.build();
        frontend.customer.register(customer);
        frontend.customer.addDefaultAddress();
        frontend.customer.logout();

        frontend.cart.add(product);
        frontend.checkout.start();

        cy.log('Wrong password shows an error and keeps the login step');
        cy.get(test.login.__fields.email._).type(customer.email);
        cy.get(test.login.__fields.password._).type('wrong-password');
        cy.get(test.login._buttonLogin).click();
        validation.hasErrorMessage('Invalid login or password.');

        cy.log('Correct password continues with the billing step');
        frontend.checkout.intercept();
        cy.get(test.login.__fields.email._).clear().type(customer.email);
        cy.get(test.login.__fields.password._).clear().type(customer.password);
        cy.get(test.login._buttonLogin).click();
        cy.get(test.billing._section).should('have.class', 'active');
        cy.get(test.billing._addressSelect).find('option:selected').should('include.text', address.street1);

        cy.get(test.billing._buttonContinue).click();
        cy.wait('@saveBilling');
        frontend.checkout.shippingMethod('flatrate_flatrate');
        frontend.checkout.payment('cashondelivery');

        frontend.checkout.placeOrder().then((orderNumber) => {
            cy.contains(success._orderNumber, success.orderNumberText).find('a').should('have.text', orderNumber).click();
            cy.get(orders.view._title).should('include.text', `Order #${orderNumber}`);

            cy.log('Reorder puts the product back into the cart');
            cy.get(orders.view._buttonReorder).first().click();
            cy.url().should('include', cart.url);
            cy.get(cart._table).should('include.text', product.name);
        });
    });
});
