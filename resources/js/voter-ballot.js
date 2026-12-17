// Keep native controls in the same form when an office is hidden so all offices
// reach Laravel's review validator, including choices restored from a saved review.
export default (initial, officeIds, errors = {}) => ({
    choices: initial,
    officeIds,
    index: 0,
    errors,
    attempted: null,

    init() {
        const anchor = Number(location.hash.match(/^#office-(\d+)$/)?.[1]);
        const invalid = this.officeIds.find(id => this.errors[id]);
        const requested = this.officeIds.indexOf(invalid ?? anchor);
        if (requested !== -1) {
            this.index = requested;
            this.focusOffice(invalid ? 'error-' : 'office-');
        }
    },
    get office() { return this.officeIds[this.index]; },
    get answered() { return this.officeIds.filter(id => this.choices[id].length).length; },
    has(office, value) { return this.choices[office].includes(value); },
    selectedCount(office) { return this.choices[office].filter(value => value !== 'abstain').length; },
    move(index) {
        if (index < 0 || index >= this.officeIds.length) return;
        this.index = index;
        this.attempted = null;
        this.focusOffice();
    },
    focusOffice(prefix = 'office-') {
        this.$nextTick(() => {
            const heading = document.getElementById(prefix + this.office);
            heading?.focus({ preventScroll: true });
            const target = prefix === 'office-' ? this.$root.querySelector('.office-tools') : heading;
            target?.scrollIntoView({ block: 'start' });
        });
    },
    advance() {
        if (!this.choices[this.office].length) {
            this.attempted = this.office;
            this.focusOffice('error-');
            return;
        }
        const next = this.index + 1;
        this.move(next < this.officeIds.length ? next : this.officeIds.findIndex(id => !this.choices[id].length));
    },
    change(office, input) {
        delete this.errors[office];
        this.attempted = null;
        const { value, checked, type } = input;
        if (type === 'radio' || value === 'abstain') {
            this.choices[office] = checked ? [value] : [];
            return;
        }
        const remaining = this.choices[office].filter(choice => choice !== value && choice !== 'abstain');
        this.choices[office] = checked ? [...remaining, value] : remaining;
    },
});
