import { render } from './markdown';

/*
 * The website chat. The conversation lives in this page only: it is sent along
 * with each question and gone on reload.
 */
const MAX_HISTORY = 11;

function bubble(classes) {
    const node = document.createElement('div');
    node.className = `chat-enter ${classes}`;
    return node;
}

async function* events(response) {
    const reader = response.body.pipeThrough(new TextDecoderStream()).getReader();
    let buffer = '';

    while (true) {
        const { value, done } = await reader.read();
        if (done) return;
        buffer += value;

        let end;
        while ((end = buffer.indexOf('\n\n')) !== -1) {
            const block = buffer.slice(0, end);
            buffer = buffer.slice(end + 2);
            const data = block.split('\n').find((line) => line.startsWith('data:'));
            if (data) yield JSON.parse(data.slice(5));
        }
    }
}

function chat(root) {
    const section = root.closest('.chat');
    const log = root.querySelector('[data-chat-log]');
    const form = root.querySelector('[data-chat-form]');
    const input = form.querySelector('textarea');
    const send = form.querySelector('[type="submit"]');
    const reset = section.querySelector('[data-chat-reset]');
    const starters = root.querySelector('[data-chat-starters]');
    const welcome = root.querySelector('[data-chat-welcome]');
    const context = section.querySelector('[data-chat-context]');
    const strings = JSON.parse(root.querySelector('[data-chat-strings]').textContent);
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    let history = [];
    let controller = null;

    const mode = () => section.querySelector('[name="chat-mode"]:checked')?.value ?? 'demo';

    function scrollDown(force = false) {
        const nearBottom = log.scrollHeight - log.scrollTop - log.clientHeight < 120;
        if (force || nearBottom) log.scrollTop = log.scrollHeight;
    }

    function clear() {
        controller?.abort();
        history = [];
        log.replaceChildren(welcome);
        const mine = mode() === 'me';
        welcome.textContent = mine ? strings.welcomeMine : strings.welcome;
        context.textContent = mine ? strings.contextMine : strings.contextDemo;
        if (starters) starters.hidden = false;
        reset.hidden = true;
    }

    async function ask(question) {
        question = question.trim();
        if (!question || controller) return;

        if (starters) starters.hidden = true;
        reset.hidden = false;
        send.disabled = true;

        const asked = bubble('ml-auto w-fit max-w-[85%] whitespace-pre-wrap rounded-2xl rounded-tr-sm bg-ink px-4 py-2.5 text-cream');
        const who = document.createElement('span');
        who.className = 'sr-only';
        who.textContent = `${strings.you}: `;
        asked.append(who, question);

        const reply = bubble('answer max-w-[95%] rounded-2xl rounded-tl-sm bg-paper-deep px-4 py-2.5');
        const status = document.createElement('p');
        status.className = 'text-sm text-muted';
        status.textContent = strings.thinking;
        const body = document.createElement('div');
        reply.append(body, status);

        log.append(asked, reply);
        scrollDown(true);

        history.push({ role: 'user', content: question });
        const sent = history.slice(-MAX_HISTORY);
        controller = new AbortController();
        let text = '';
        let frame = 0;

        const fail = (message) => {
            /* Show whatever arrived, and the error under it: text had hidden the status line. */
            cancelAnimationFrame(frame);
            if (text) render(body, text);
            status.hidden = false;
            status.textContent = message;
            status.className = 'text-danger';
            history.pop();
        };

        try {
            const response = await fetch(root.dataset.endpoint, {
                method: 'POST',
                signal: controller.signal,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'text/event-stream, application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ mode: mode(), messages: sent }),
            });

            if (!response.ok) {
                const problem = await response.json().catch(() => ({}));
                fail(problem.message ?? strings.failed);
                return;
            }

            let finished = false;

            for await (const event of events(response)) {
                if (event.type === 'text') {
                    text += event.text;
                    status.hidden = true;
                    frame ||= requestAnimationFrame(() => {
                        frame = 0;
                        render(body, text);
                        scrollDown();
                    });
                } else if (event.type === 'tool') {
                    status.hidden = false;
                    status.textContent = strings.checking.replace(':tool', strings.tools[event.name] ?? event.title);
                    scrollDown();
                } else if (event.type === 'error') {
                    fail(event.message);
                    return;
                } else if (event.type === 'done') {
                    finished = true;
                }
            }

            cancelAnimationFrame(frame);
            render(body, text);

            if (!finished || !text) {
                fail(strings.failed);
                return;
            }

            status.remove();
            history.push({ role: 'assistant', content: text.slice(0, 8000) });
            scrollDown();
        } catch (error) {
            if (error.name !== 'AbortError') fail(strings.failed);
        } finally {
            controller = null;
            send.disabled = false;
        }
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (controller || !input.value.trim()) return;
        const question = input.value;
        input.value = '';
        ask(question);
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    reset.addEventListener('click', () => {
        clear();
        input.focus();
    });

    section.querySelectorAll('[name="chat-mode"]').forEach((radio) => radio.addEventListener('change', clear));

    return {
        ask(question) {
            section.scrollIntoView({ block: 'nearest' });
            ask(question);
        },
    };
}

const roots = document.querySelectorAll('[data-chat]');
const chats = [...roots].map(chat);

/* Question buttons anywhere on a page with the chat send it straight away. */
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-ask]');
    if (button && chats[0]) chats[0].ask(button.dataset.ask);
});

/* The guides link to /chat?q=… so an example can be tried. */
const question = new URLSearchParams(location.search).get('q');
if (question && chats[0]) chats[0].ask(question);
