const test = cy.openmage.test.frontend.wishlist.config;
const login = cy.openmage.test.frontend.customer.login.config;
const product = cy.openmage.test.frontend.catalog.product.config;
const cart = cy.openmage.test.frontend.checkout.cart.config;
const frontend = cy.openmage.frontend;
const validation = cy.openmage.validation;

const simple = frontend.products.simple;
const simple2 = frontend.products.simple2;

describe('Checks wishlist', () => {
    it('asks a guest to log in', () => {
        cy.visit(simple.url);
        cy.get(product._linkWishlist).click();
        cy.url().should('include', login.url);
    });

    it('adds products, moves one to the cart and removes the other', () => {
        frontend.customer.register(frontend.customer.build());

        cy.visit(test.url);
        cy.get(test._title).should('include.text', test.title);
        cy.get(test._empty).should('include.text', 'You have no items in your wishlist.');

        [simple, simple2].forEach((item) => {
            cy.visit(item.url);
            cy.get(product._linkWishlist).click();
            cy.url().should('include', test.url);
            validation.hasSuccessMessage(`${item.name} has been added to your wishlist.`);
        });
        cy.get(test._row).should('have.length', 2);

        cy.log('Add to cart moves the item out of the wishlist');
        cy.get(test._row).contains(test._productName, simple.name).parents('tr').find(test._buttonAddToCart).click();
        cy.url().should('include', cart.url);
        cy.get(cart._row).should('have.length', 1).and('include.text', simple.name);

        cy.visit(test.url);
        cy.get(test._row).should('have.length', 1).and('include.text', simple2.name);

        cy.log('Remove the last item');
        cy.on('window:confirm', () => true);
        cy.get(test._row).first().find(test._linkRemove).click();
        cy.get(test._empty).should('include.text', 'You have no items in your wishlist.');
    });
});
