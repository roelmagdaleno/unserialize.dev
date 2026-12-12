// Adds a Copy button to each code block on a documentation page.
const copyLabel = 'Copy';
const copiedLabel = 'Copied';
const resetDelay = 1500;

function addCopyButton(block) {
    const wrapper = document.createElement('div');
    const button = document.createElement('button');

    wrapper.className = 'relative';
    block.classList.add('pr-20');
    block.replaceWith(wrapper);
    wrapper.append(block, button);

    button.type = 'button';
    button.textContent = copyLabel;
    button.className = 'absolute top-2 right-2 rounded-md border border-zinc-300 bg-white px-2.5 py-1 text-sm font-medium text-zinc-700 hover:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700 dark:focus-visible:outline-blue-300';

    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(block.textContent);
        } catch {
            return;
        }

        button.textContent = copiedLabel;
        setTimeout(() => button.textContent = copyLabel, resetDelay);
    });
}

document.querySelectorAll('article pre[data-lang]').forEach(addCopyButton);
