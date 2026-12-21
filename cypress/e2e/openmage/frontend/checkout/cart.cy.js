const test = cy.openmage.test.frontend.checkout.cart.config;
const product = cy.openmage.test.frontend.catalog.product.config;
const frontend = cy.openmage.frontend;
const validation = cy.openmage.validation;

const simple = frontend.products.simple;
const simple2 = frontend.products.simple2;
const configurable = frontend.products.configurable;

describe('Checks shopping cart', () => {
    it('shows an empty cart', () => {
        cy.visit(test.url);
        cy.get(test._title).should('include.text', test.emptyTitle);
        cy.get('.cart-empty').should('include.text', 'You have no items in your shopping cart.');
    });

    it('adds products, updates quantities and removes items', () => {
        frontend.cart.add(simple);
        cy.get(test._title).should('include.text', test.title);
        cy.get(test.minicart._count).should('have.text', '1');
        cy.get(test._row).should('have.length', 1);
        cy.get(test._row).first().find(test._rowSubtotal).should('include.text', frontend.price(simple.price));

        frontend.cart.add(simple2, 2);
        cy.get(test._row).should('have.length', 2);
        cy.get(test.minicart._count).should('have.text', '3');

        cy.log('Update the quantity of the first item');
        cy.get(test._row).contains(test._productName, simple.name).parents('tr').find(test._qty).clear().type('3');
        cy.get(test._buttonUpdate).filter(':visible').first().click();
        cy.get(test._row).contains(test._productName, simple.name).parents('tr').find(test._rowSubtotal)
            .should('include.text', frontend.price(3 * simple.price));
        frontend.checkout.assertTotals(test._totalsRows, { subtotal: frontend.price(3 * simple.price + 2 * simple2.price) });
        cy.get(test.minicart._count).should('have.text', '5');

        cy.log('Remove the first item');
        cy.get(test._row).contains(test._productName, simple.name).parents('tr').find(test._buttonRemove).click();
        cy.get(test._row).should('have.length', 1).and('include.text', simple2.name);
        frontend.checkout.assertTotals(test._totalsRows, { subtotal: frontend.price(2 * simple2.price) });

        cy.log('Empty the cart');
        cy.get(test._buttonEmpty).click();
        cy.get(test._title).should('include.text', test.emptyTitle);
    });

    it('rejects a quantity above the stock', () => {
        frontend.cart.add(simple);
        // Above the stock of the product, below the maximum quantity allowed in the cart
        cy.get(test._row).first().find(test._qty).clear().type('1000');
        cy.get(test._buttonUpdate).filter(':visible').first().click();
        cy.get('.cart .item-msg.error, ' + validation._errorMessage).should('include.text', 'The requested quantity for "' + simple.name + '" is not available.');
    });

    it('requires the options of a configurable product and adds the chosen variant', () => {
        cy.log('Without options the product stays out of the cart');
        cy.visit(configurable.url);
        cy.get(product._buttonAddToCart).click();
        cy.get('ul.messages').should('include.text', "Please specify the product's option(s).");
        cy.get(test.minicart._count).should('have.text', '0');
        cy.url().should('not.include', test.url);

        cy.get(`#configurable_swatch_color a[title="${configurable.options.color}"]`).click();
        cy.get(`#configurable_swatch_size a[title="${configurable.options.size}"]`).click();
        cy.get(product._buttonAddToCart).click();

        frontend.cart.assertAdded(configurable);
        cy.get(test._row).should('have.length', 1);
        cy.get(test._row).first().find(test._itemOptions)
            .should('include.text', configurable.options.color)
            .and('include.text', configurable.options.size);
    });

    it('rejects an unknown coupon code', () => {
        frontend.cart.add(simple);
        cy.get(test.coupon._code).type('NO-SUCH-COUPON');
        cy.get(test.coupon._buttonApply).click();
        validation.hasErrorMessage('Coupon code "NO-SUCH-COUPON" is not valid.');
    });

    it('applies and cancels a coupon code for a logged-in customer', () => {
        // Sample data rule: 25% off for the "General" customer group
        const code = 'RTL25OFF';
        frontend.customer.register(frontend.customer.build());
        frontend.cart.add(simple);

        cy.get(test.coupon._code).type(code);
        cy.get(test.coupon._buttonApply).click();
        validation.hasSuccessMessage(`Coupon code "${code}" was applied.`);
        cy.get(test.coupon._code).should('have.value', code);
        cy.get(test._totals).should('include.text', 'Discount').and('include.text', '-' + frontend.price(simple.price * 0.25));

        cy.get(test.coupon._buttonCancel).click();
        validation.hasSuccessMessage('Coupon code was canceled.');
        cy.get(test._totals).should('not.include.text', 'Discount');
    });

    it('keeps the guest cart when the customer logs in', () => {
        const customer = frontend.customer.build();
        frontend.customer.register(customer);
        frontend.customer.logout();

        frontend.cart.add(simple2);
        frontend.customer.login(customer);

        cy.visit(test.url);
        cy.get(test._row).should('have.length', 1).and('include.text', simple2.name);
    });
});
