const assert = require('node:assert/strict');
const {readFileSync} = require('node:fs');
const {resolve} = require('node:path');
const {test} = require('node:test');
const vm = require('node:vm');

let Grid;
vm.runInNewContext(readFileSync(resolve(__dirname, '../../bin/QUI/controls/grid/Grid.js'), 'utf8'), {
    URL_OPT_DIR: '/packages/',
    Class: function (definition) { return definition; },
    require() {},
    typeOf: value => typeof value,
    define(name, dependencies, factory) {
        Grid = factory(...dependencies.map(id => id === 'Locale' ? {get: () => ''} : {}));
    }
});

function row(index) {
    const classes = new Set();
    return {
        dataset: {row: String(index)},
        retrieve: key => key === 'row' ? index : undefined,
        classList: {
            contains: name => classes.has(name),
            remove: name => classes.delete(name)
        },
        hasClass: name => classes.has(name),
        addClass: name => classes.add(name),
        removeClass: name => classes.delete(name)
    };
}

function fixture(selected) {
    const changes = [];
    const grid = {
        ...Grid,
        options: {...Grid.options, multipleSelection: selected.length > 1},
        $columnModel: [{dataIndex: 'name'}],
        $data: [{name: 'Anna'}, {name: 'Ben'}, {name: 'Clara'}],
        elements: [row(0), row(1), row(2)],
        getAttribute(key) { return this.options[key]; },
        fireEvent(name) {
            assert.equal(name, 'filterSelectionChange');
            changes.push(Array.from(this.getSelectedData(), item => item.name));
        }
    };
    grid.setSelectedIndices(selected);
    return {grid, changes};
}

test('a matching selection survives, a hidden selection stays removed after clearing', () => {
    const {grid, changes} = fixture([0]);
    grid.filter('ANN');
    assert.deepEqual(Array.from(grid.getSelectedIndices()), [0]);
    assert.deepEqual(changes, []);

    grid.filter('Ben');
    assert.equal(grid.isHidden(0), true);
    assert.deepEqual(Array.from(grid.getSelectedData()), []);
    grid.filter('');
    assert.equal(grid.isHidden(0), false);
    assert.equal(grid.elements[0].hasClass('selected'), false);
    assert.deepEqual(Array.from(grid.getSelectedIndices()), []);
    assert.deepEqual(changes, [[]]);
});

test('local sorting preserves row identity and reports a multi-selection change only once', () => {
    const {grid, changes} = fixture([0, 1, 2]);
    // Local sorting moves the elements while the data stays in its original order.
    grid.elements.reverse();
    grid.filter('Clara');
    assert.equal(grid.isHidden(0), false);
    assert.equal(grid.isHidden(2), true);
    assert.deepEqual(Array.from(grid.getSelectedIndices()), [2]);
    assert.deepEqual(Array.from(grid.getSelectedData(), item => item.name), ['Clara']);
    grid.filter('Clar');
    grid.clearFilter();
    assert.deepEqual(grid.elements.map(el => el.hasClass('selected')), [true, false, false]);
    assert.deepEqual(changes, [['Clara']]);
});

test('a range selected after sorting skips filtered rows and returns the visible records', () => {
    const {grid} = fixture([2]);
    grid.options.multipleSelection = true;
    grid.elements.reverse();
    grid.getLiParent = target => target;
    grid.getTdParent = () => null;
    grid.unique = indices => [...new Set(indices)];
    grid.fireEvent = () => {};
    grid.onRowClick({target: grid.elements[2], shift: true});
    assert.deepEqual(Array.from(grid.getSelectedData(), item => item.name).sort(), ['Anna', 'Ben', 'Clara']);
    grid.filter('a');
    assert.deepEqual(Array.from(grid.getSelectedData(), item => item.name).sort(), ['Anna', 'Clara']);
    assert.deepEqual(grid.elements.map(el => el.hasClass('selected')), [true, false, true]);

    grid.onRowClick({target: grid.elements[0], control: true});
    assert.deepEqual(Array.from(grid.getSelectedData(), item => item.name), ['Anna']);
    assert.deepEqual(grid.elements.map(el => el.hasClass('selected')), [false, false, true]);

    grid.onRowClick({target: grid.elements[0], shift: true});
    assert.deepEqual(Array.from(grid.getSelectedData(), item => item.name).sort(), ['Anna', 'Clara']);
    assert.deepEqual(grid.elements.map(el => el.hasClass('selected')), [true, false, true]);
});
