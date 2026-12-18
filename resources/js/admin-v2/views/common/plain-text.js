// Buefy dialogs, snackbars and toasts show their `message` as HTML.
// Run names and other text typed by users through these helpers so a
// name like "<b>Hold</b> & Co" is shown exactly as written.

const ENTITIES = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'};

export function escapeHtml(value) {
    if (value === null || value === undefined) {
        return '';
    }
    return String(value).replace(/[&<>"']/g, character => ENTITIES[character]);
}

// Tag for message templates: the template's own markup is kept, every
// interpolated value is shown as plain text. Arrays are joined by ", ".
export function html(strings, ...values) {
    return strings.reduce((message, string, index) => {
        if (index === 0) {
            return string;
        }
        const value = values[index - 1];
        const text = Array.isArray(value) ? value.map(escapeHtml).join(', ') : escapeHtml(value);
        return message + text + string;
    }, '');
}
