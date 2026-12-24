/*
 * The little Markdown a chat answer uses: paragraphs, lists, tables, bold,
 * code and links. Everything goes in as text nodes, so nothing the model
 * writes can become HTML.
 */

const INLINE = /\*\*([^*]+)\*\*|`([^`]+)`|\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)|(https?:\/\/[^\s<>()]+[^\s<>().,;:!?])/g;

function inline(parent, text) {
    let last = 0;

    for (const match of text.matchAll(INLINE)) {
        parent.append(text.slice(last, match.index));
        const [, bold, code, label, url, bare] = match;

        if (bold !== undefined) {
            parent.append(element('strong', bold));
        } else if (code !== undefined) {
            parent.append(element('code', code));
        } else {
            const link = element('a', label ?? bare);
            link.href = url ?? bare;
            link.target = '_blank';
            link.rel = 'noopener noreferrer nofollow';
            parent.append(link);
        }

        last = match.index + match[0].length;
    }

    parent.append(text.slice(last));
}

function element(tag, text) {
    const node = document.createElement(tag);
    if (text !== undefined) node.textContent = text;
    return node;
}

function kind(line) {
    if (/^\s*\|.*\|\s*$/.test(line)) return 'table';
    if (/^\s*[-*•]\s+/.test(line)) return 'ul';
    if (/^\s*\d+[.)]\s+/.test(line)) return 'ol';
    if (/^#{1,6}\s+/.test(line)) return 'heading';
    return line.trim() === '' ? 'blank' : 'p';
}

function table(lines) {
    const cells = (line) => line.trim().replace(/^\||\|$/g, '').split('|').map((cell) => cell.trim());
    const wrapper = element('div');
    wrapper.className = 'answer-table overflow-x-auto';
    const node = element('table');
    const body = element('tbody');
    const separator = /^\s*\|?[\s:|-]+\|?\s*$/;

    lines.forEach((line, index) => {
        if (separator.test(line)) return;
        const header = index === 0 && lines[1] !== undefined && separator.test(lines[1]);
        const row = element('tr');
        for (const cell of cells(line)) {
            const td = element(header ? 'th' : 'td');
            inline(td, cell);
            row.append(td);
        }
        if (header) {
            const head = element('thead');
            head.append(row);
            node.append(head);
        } else {
            body.append(row);
        }
    });

    node.append(body);
    wrapper.append(node);
    return wrapper;
}

export function render(container, text) {
    const nodes = [];
    const lines = text.split('\n');

    for (let i = 0; i < lines.length; ) {
        const type = kind(lines[i]);

        if (type === 'blank') {
            i++;
            continue;
        }

        const group = [lines[i++]];
        while (i < lines.length && type !== 'heading' && kind(lines[i]) === type) group.push(lines[i++]);

        if (type === 'table') {
            nodes.push(table(group));
        } else if (type === 'ul' || type === 'ol') {
            const list = element(type);
            for (const line of group) {
                const item = element('li');
                inline(item, line.replace(/^\s*([-*•]|\d+[.)])\s+/, ''));
                list.append(item);
            }
            nodes.push(list);
        } else if (type === 'heading') {
            const heading = element('h4');
            inline(heading, group[0].replace(/^#{1,6}\s+/, ''));
            nodes.push(heading);
        } else {
            const paragraph = element('p');
            group.forEach((line, index) => {
                if (index > 0) paragraph.append(element('br'));
                inline(paragraph, line);
            });
            nodes.push(paragraph);
        }
    }

    container.replaceChildren(...nodes);
}
