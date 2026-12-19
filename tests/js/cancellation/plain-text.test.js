import test from 'node:test';
import assert from 'node:assert/strict';
import {plainText} from '../../../resources/js/admin-v2/views/cancellation/plain-text.js';

test('markup and ampersands are shown as typed', () => {
    assert.equal(plainText('<b>Syg</b> & træt'), '&lt;b&gt;Syg&lt;/b&gt; &amp; træt');
});

test('quotes are shown as typed', () => {
    assert.equal(plainText(`Han sagde "nej" og 'måske'`), 'Han sagde &quot;nej&quot; og &#39;måske&#39;');
});

test('ordinary text is unchanged', () => {
    assert.equal(plainText('Jeg kan ikke spille i dag'), 'Jeg kan ikke spille i dag');
});
