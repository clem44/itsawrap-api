import assert from 'node:assert/strict';
import test from 'node:test';
import { splitPageManager } from '../../resources/js/admin/split-page-manager.js';

test('the ingredient edit action follows the selected record', () => {
    const page = splitPageManager({
        editing: false,
        form: { id: null },
        storeAction: '/admin/ingredients',
        updateAction: '/admin/ingredients/__ID__',
        get formAction() {
            return this.editing ? this.updateAction.replace('__ID__', this.form.id) : this.storeAction;
        },
        openEdit(record) {
            this.editing = true;
            this.form = record;
        },
    });

    const component = { ...page.data, ...page.methods };
    page.methods.openEdit.call(component, { id: 12 });

    const submittedAction = page.computed?.formAction?.call(component) ?? component.formAction;

    assert.equal(submittedAction, '/admin/ingredients/12');
});
