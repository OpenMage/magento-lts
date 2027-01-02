const attributes = {
    _: 'a[href*="/catalog_product_attribute/"]',
    url: 'admin/catalog_product_attribute',
    title: 'Manage Attributes',
};

describe('Product attribute option swatches', () => {
    beforeEach(() => {
        cy.openmage.admin.login();
        cy.openmage.admin.goToPage(attributes, attributes);
        cy.get('button[title="Add New Attribute"]').first().click();
    });

    ['select', 'multiselect'].forEach(input => {
        it(`enables the per-option controls only for the selected mode on a ${input}`, () => {
            cy.get('#swatch_mode').should('be.disabled').and('not.be.visible');
            cy.get('#frontend_input').select(input);
            cy.get('#swatch_mode').should('be.visible').select('color');
            cy.get('#product_attribute_tabs_labels').click();
            cy.get('#add_new_option_button').click();
            cy.get('.option-row [data-visual-color] input[type=color]').should('be.visible')
                .invoke('val', '#ffffff').trigger('change');
            cy.get('.option-row [data-use-color]').should('be.checked');
            cy.get('.option-row [data-color-value]').should('be.enabled').and('have.value', '#ffffff');
            cy.get('.option-row input[type=file]').should('not.be.visible');

            cy.get('#product_attribute_tabs_main').click();
            cy.get('#swatch_mode').select('image');
            cy.get('#product_attribute_tabs_labels').click();
            cy.get('.option-row [data-color-value]').should('be.disabled');
            cy.get('.option-row input[type=file]').should('be.visible').selectFile({
                contents: Cypress.Buffer.from('<svg xmlns="http://www.w3.org/2000/svg"><circle r="2"/></svg>'),
                fileName: 'tile.svg',
                mimeType: 'image/svg+xml',
            });
            cy.get('.option-row [data-upload]').should('be.enabled');

            cy.get('#product_attribute_tabs_main').click();
            cy.get('#swatch_mode').select('None');
            cy.get('#product_attribute_tabs_labels').click();
            cy.get('.option-row [data-option-visual]').should('not.be.visible');
            cy.get('.option-row input[type=color]').should('not.be.visible');
            cy.get('.option-row [data-upload]').should('be.disabled');
            cy.get('.option-row input[type=file]').should('not.have.attr', 'name');
        });
    });
});
