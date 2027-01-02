for (const type of ['quote', 'catalog']) {
    const test = cy.openmage.test.backend.promo[type].config;

    describe(test.index.title, () => {
        it('keeps global and store view fields separate in Rule Information', () => {
            cy.openmage.admin.login();
            cy.openmage.admin.goToPage(test, test.index);
            test.index.__buttons.add.click();

            cy.get('#rule_name').type('Seasonal offer');
            cy.get('#rule_description').type('Default description');
            cy.get('#rule_is_active').select('0');
            cy.get('#rule_customer_group_ids').select('0');
            cy.get('#rule_website_ids').then(website => {
                if (website.is(':hidden')) {
                    cy.get('#rule_store_name_fieldset, #rule_store_description_fieldset').should('not.exist');
                    return;
                }

                cy.wrap(website).select(0);
                for (const field of ['name', 'description']) {
                    cy.get('#rule_store_' + field + '_fieldset .store-scope .tree-store-scope table.form-list.stores-tree')
                        .within(() => {
                            cy.get('td.website-label label').should('be.visible');
                            cy.get('td.store-group-label label').should('be.visible');
                            cy.get('td.store-label label').should('be.visible');
                        });
                }
                const names = '#rule_store_name_fieldset td.store-value input';
                const descriptions = '#rule_store_description_fieldset td.store-value textarea';
                cy.get(names).first().type('Offre spéciale');
                cy.get(descriptions).last().type('Rabatt & Versand');
                cy.get('#rule_discount_amount').type('10', {force: true});
                test.new.__buttons.saveAndContinue.click();
                cy.openmage.validation.hasSuccessMessage();

                cy.get('#rule_name').should('have.value', 'Seasonal offer');
                cy.get('#rule_description').should('have.value', 'Default description');
                cy.get(names).first().should('have.value', 'Offre spéciale').clear();
                cy.get(descriptions).first().should('have.value', '');
                cy.get(descriptions).last().should('have.value', 'Rabatt & Versand');
                test.edit.__buttons.saveAndContinue.click();
                cy.openmage.validation.hasSuccessMessage();
                cy.get(names).first().should('have.value', '');
                cy.get(descriptions).last().should('have.value', 'Rabatt & Versand');
                test.edit.__buttons.delete.click();
                cy.openmage.validation.hasSuccessMessage();
            });
        });
    });
}
