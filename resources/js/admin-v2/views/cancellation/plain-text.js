const replacements = {
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;',
};

/**
 * Turns text a player typed into HTML that shows the same characters.
 * Buefy dialogs read `message` as HTML, so `<b>` or `&` would otherwise change the text.
 */
export function plainText(text) {
    return String(text ?? '').replace(/[&<>"']/g, character => replacements[character]);
}
