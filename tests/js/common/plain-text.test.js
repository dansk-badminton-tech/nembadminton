import test from 'node:test';
import assert from 'node:assert/strict';
import {escapeHtml, html} from '../../../resources/js/admin-v2/views/common/plain-text.js';

test('a name with markup characters is shown as written', () => {
    assert.equal(escapeHtml('<b>Hold</b> & Co'), '&lt;b&gt;Hold&lt;/b&gt; &amp; Co');
    assert.equal(escapeHtml(`"Kopi" af 'A'`), '&quot;Kopi&quot; af &#39;A&#39;');
});

test('a missing name is shown as empty text', () => {
    assert.equal(escapeHtml(null), '');
    assert.equal(escapeHtml(undefined), '');
    assert.equal(escapeHtml(3), '3');
});

test('a message keeps its own formatting but shows names as written', () => {
    const name = '<b>Hold</b> & Co';
    assert.equal(
        html`Slet <strong>${name}</strong>?`,
        'Slet <strong>&lt;b&gt;Hold&lt;/b&gt; &amp; Co</strong>?'
    );
});

test('a list of names is shown as written and joined by comma', () => {
    assert.equal(html`Sprunget over: ${['A & B', '<i>C</i>']}`, 'Sprunget over: A &amp; B, &lt;i&gt;C&lt;/i&gt;');
});
