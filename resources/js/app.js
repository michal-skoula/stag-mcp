import './chat';

/* Copy buttons: the URL people paste into their assistant, prompts, commands. */
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy]');

    if (button) {
        const label = button.textContent;

        try {
            await navigator.clipboard.writeText(button.dataset.copy);
            button.textContent = button.dataset.copied;
        } catch {
            /* No clipboard access: select the text so it can be copied by hand. */
            const code = button.parentElement.querySelector('code');
            if (code) getSelection().selectAllChildren(code);
        }

        setTimeout(() => (button.textContent = label), 2000);
    }

    if (event.target.closest('[data-close-menu]')) {
        document.getElementById('site-menu')?.hidePopover();
    }
});
