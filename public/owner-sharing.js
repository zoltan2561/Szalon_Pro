(() => {
    const announce = (scope, message) => {
        const status = scope.querySelector('[data-share-status]');
        if (status) status.textContent = message;
    };

    const copyFromField = async field => {
        try {
            if (!navigator.clipboard?.writeText) throw new Error('clipboard-unavailable');
            await navigator.clipboard.writeText(field.value);
            return true;
        } catch {
            field.focus();
            field.select();
            try {
                return document.execCommand('copy');
            } catch {
                return false;
            }
        }
    };

    const imageReady = image => new Promise(resolve => {
        if (image.complete && image.naturalWidth > 0) return resolve(true);
        const finish = ok => () => resolve(ok);
        image.addEventListener('load', finish(true), { once: true });
        image.addEventListener('error', finish(false), { once: true });
        setTimeout(finish(false), 4000);
    });

    const clearPrintRoot = () => {
        document.querySelectorAll('.share-print-root').forEach(node => node.remove());
        document.body.classList.remove('share-printing');
    };

    document.querySelectorAll('[data-share-copy], [data-share-print]').forEach(button => { button.hidden = false; });

    document.addEventListener('click', async event => {
        const copy = event.target.closest('[data-share-copy]');
        if (copy) {
            const field = document.querySelector(copy.dataset.shareCopy);
            const scope = copy.closest('[data-share-scope]') || document;
            if (!field) return;
            const copied = await copyFromField(field);
            if (!copied) {
                field.focus();
                field.select();
            }
            announce(scope, copied ? copy.dataset.success : copy.dataset.manual);
            return;
        }

        const print = event.target.closest('[data-share-print]');
        if (!print) return;
        const sheet = document.getElementById(print.dataset.sharePrint);
        const scope = print.closest('[data-share-scope]') || document;
        if (!sheet) return;
        clearPrintRoot();
        const root = sheet.cloneNode(true);
        root.removeAttribute('id');
        root.hidden = false;
        root.classList.add('share-print-root');
        const image = root.querySelector('img[data-src]');
        if (image) image.src = image.dataset.src;
        document.body.append(root);
        if (image && !await imageReady(image)) {
            clearPrintRoot();
            announce(scope, print.dataset.failed);
            return;
        }
        announce(scope, print.dataset.opening);
        document.body.classList.add('share-printing');
        window.addEventListener('afterprint', clearPrintRoot, { once: true });
        window.print();
    });
})();
