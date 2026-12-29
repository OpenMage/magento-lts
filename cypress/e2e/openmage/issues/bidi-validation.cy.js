describe('Directional controls in Prototype validation', () => {
    beforeEach(() => {
        cy.intercept('GET', '/bidi-validation-fixture', {
            headers: {'content-type': 'text/html'},
            body: `<!doctype html><meta charset="UTF-8">
                <script src="/js/prototype/prototype.js"></script>
                <script src="/js/lib/ccard.js"></script>
                <script src="/js/prototype/validation.js"></script>`,
        });
        cy.visit('/bidi-validation-fixture');
    });

    it('rejects marks in structured inputs without treating them as empty optional values', () => {
        cy.window().then(({Validation}) => {
            const field = {id: 'test_cc_number', className: 'number-range-1-200 digits-range-1-200'};
            const cases = [
                ['validate-email', '\u200Fuser@example.com'],
                ['validate-email', 'user@exam\u202Eple.com'],
                ['validate-email', 'user@example.com\u202C'],
                ['validate-emailSender', 'Shop\u061C'],
                ['validate-url', 'https://exam\u2066ple.com/'],
                ['validate-clean-url', 'https://www.example\u200Fcom'],
                ['validate-street', '123 Test Street\u200E'],
                ['validate-zip-international', 'SW1A\u2069 1AA'],
                ['validate-number-range', '12\u200F3'],
                ['validate-digits-range', '12\u200F3'],
                ['validate-greater-than-zero', '1\u200F2'],
                ['validate-zero-or-greater', '1\u200F2'],
                ['validate-cc-number', '4111\u200F111111111111'],
                ['required-entry', ' \u200F\u202C '],
            ];
            cases.forEach(([rule, value]) => {
                expect(Validation.get(rule).test(value, field), rule).to.equal(false);
            });
        });
    });

    it('keeps international text, optional blank fields and localized numbers valid', () => {
        cy.window().then(({Validation}) => {
            const cases = [
                ['validate-email', 'user+shop@example.com'],
                ['validate-email', 'أحمد@example.com'],
                ['validate-email', ''],
                ['validate-emailSender', 'متجر المثال'],
                ['validate-url', 'https://example.com/العربية'],
                ['validate-clean-url', 'https://www.example.com'],
                ['validate-zip-international', 'SW1A 1AA'],
                ['validate-greater-than-zero', '1,5'],
                ['required-entry', 'Example \u200Fשלום'],
            ];
            cases.forEach(([rule, value]) => {
                expect(Validation.get(rule).test(value), rule).to.equal(true);
            });
        });
    });
});
