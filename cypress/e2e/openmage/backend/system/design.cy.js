const test = cy.openmage.test.backend.system.design.config;
const check = cy.openmage.check;
const tools = cy.openmage.tools;
const validation = cy.openmage.validation;

describe(`Checks admin system "${test.index.title}"`, () => {
    beforeEach('Log in the user', () => {
        cy.openmage.admin.login();
        cy.openmage.admin.goToPage(test, test.index);
    });

    it(`tests save empty values, no js`, () => {
        test.index.__buttons.add.click();
        validation.removeClasses(test.new);

        // TODO: Clicking "Save" instead of "Save and Continue" because not implemented in this section
        test.new.__buttons.save.click();
        validation.hasErrorMessage('Custom Design is required field.', { match: 'have.text' });
    });

    it(`tests save design`, () => {
        test.index.__buttons.add.click();
        cy.get(test.new.__fields.design._).select('rwd/default');

        test.new.__buttons.save.click();
        validation.hasSuccessMessage('The design change has been saved.', { match: 'have.text' });
    });

    it(`tests save design, 2nd time`, () => {
        test.index.__buttons.add.click();
        cy.get(test.new.__fields.design._).select('rwd/default');

        test.new.__buttons.save.click();
        validation.hasErrorMessage('Your design change for the specified store intersects with another one, please specify another date range.', { match: 'have.text' });
    });

    it(`tests delete last added design`, () => {
        tools.grid.clickFirstRow(test.index);

        test.edit.__buttons.delete.click();
        validation.hasSuccessMessage('The design change has been deleted.', { match: 'have.text' });
    });

    it(`tests index route`, () => {
        validation.pageElements(test, test.index);

        tools.grid.clickSortedColumn(test.index);
        cy.openmage.admin.goToPage(test, test.index);
        check.gridSort(test, test.index, 'desc');
    });

    it(`tests edit route`, () => {
        // TODO: There is no edit route for design updates, update sample data?
        validation.pageElements(test, test.index);

        //test.edit.__buttons.reset.click(test.edit.url);
        //test.edit.__buttons.back.click(test.index.url);
    });

    it(`tests new route`, () => {
        test.index.__buttons.add.click();
        validation.pageElements(test, test.new);

        test.new.__buttons.reset.click(test.new.url);
        test.new.__buttons.back.click(test.index.url);
    });
});
