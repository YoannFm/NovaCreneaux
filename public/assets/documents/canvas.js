/*
 * Canevas de l'editeur de modeles, charge dans le cadre du document (mode edition du rendu). Selection d'un bloc,
 * saisie du texte sur place, deplacement (poignee et Sortable), depot d'un bloc venu de la palette. Rien n'est
 * enregistre ici : chaque geste part en message a l'editeur (editor.js), qui tient le modele.
 */
(() => {
    const documentRoot = document.querySelector('.nc-document');
    let labels = {};
    let editable = true;
    let selected = null;

    function send(message) {
        window.parent.postMessage(Object.assign({ nc: true }, message), '*');
    }

    function blocks() {
        return Array.from(documentRoot.querySelectorAll(':scope > .nc-block'));
    }

    function indexOf(block) {
        return Number(block.dataset.block);
    }

    // ---- Selection et saisie ---------------------------------------------------------------------------------

    function select(index, notify = true) {
        selected = index;
        for (const block of blocks()) {
            const active = indexOf(block) === index;
            block.classList.toggle('nc-selected', active);
            block.querySelectorAll('[data-field]').forEach((field) => {
                field.contentEditable = active && editable ? 'true' : 'false';
            });
        }
        if (notify) send({ type: 'select', index });
    }

    // Pendant la construction, rien ne quitte la page : liens (menu d'une page du site compris) et formulaires
    document.addEventListener('click', (event) => {
        if (editable && event.target.closest('a')) event.preventDefault();
    }, true);
    document.addEventListener('submit', (event) => {
        if (editable) event.preventDefault();
    }, true);

    documentRoot.addEventListener('click', (event) => {
        if (!editable) return;
        const block = event.target.closest('.nc-block');
        if (event.target.closest('.nc-tools button')) return;
        if (block && indexOf(block) !== selected) {
            select(indexOf(block));
            const field = event.target.closest('[data-field]');
            if (field) field.focus();
        }
    });
    document.addEventListener('click', (event) => {
        if (editable && !event.target.closest('.nc-document')) select(null);
    });

    documentRoot.addEventListener('input', (event) => {
        const field = event.target.closest('[data-field]');
        const block = field?.closest('.nc-block');
        if (block) send({ type: 'text', index: indexOf(block), field: field.dataset.field, html: field.innerHTML });
    });

    documentRoot.addEventListener('focusin', (event) => {
        if (event.target.closest('[data-field]')) send({ type: 'focus' });
    });

    /*
     * Dernier endroit du texte ou se trouvait le curseur : un clic dans l'editeur (menu des variables) retire le
     * focus du cadre, et la mise en forme doit s'appliquer la ou l'on ecrivait.
     */
    let caret = null;
    document.addEventListener('selectionchange', () => {
        const selection = document.getSelection();
        const node = selection.rangeCount ? selection.anchorNode : null;
        // Le curseur peut etre sur un texte ou directement sur un element (champ vide)
        const field = (node?.nodeType === Node.ELEMENT_NODE ? node : node?.parentElement)?.closest('[data-field][contenteditable="true"]');
        if (field) caret = { field, range: selection.getRangeAt(0).cloneRange() };
    });

    function restoreSelection() {
        if (!caret || !caret.field.isConnected || caret.field.contentEditable !== 'true') return null;
        window.focus();
        caret.field.focus();
        const selection = document.getSelection();
        selection.removeAllRanges();
        selection.addRange(caret.range);
        return caret.field;
    }

    // Coller : texte simple seulement (le texte d'une page web apporterait ses styles)
    documentRoot.addEventListener('paste', (event) => {
        if (!event.target.closest('[data-field]')) return;
        event.preventDefault();
        document.execCommand('insertText', false, event.clipboardData.getData('text/plain'));
    });

    document.addEventListener('keydown', (event) => {
        const typing = event.target.closest && event.target.closest('[data-field]');
        const key = event.key.toLowerCase();
        if ((event.ctrlKey || event.metaKey) && key === 's') {
            event.preventDefault(); // sinon le navigateur proposerait d'enregistrer la page
            send({ type: 'save' });
        } else if ((event.ctrlKey || event.metaKey) && !typing && (key === 'z' || key === 'y')) {
            event.preventDefault();
            send({ type: 'undo', redo: key === 'y' || event.shiftKey });
        } else if (!typing && selected !== null && event.key === 'Delete') {
            // Suppr seulement : Retour arriere, tape hors du texte par megarde, effacait tout le bloc
            event.preventDefault();
            send({ type: 'action', action: 'delete', index: selected });
        }
    });

    // ---- Outils d'un bloc : poignee et boutons ----------------------------------------------------------------

    function addTools() {
        for (const block of blocks()) {
            const index = indexOf(block);
            const tools = document.createElement('div');
            tools.className = 'nc-tools';
            tools.contentEditable = 'false';
            const handle = document.createElement('span');
            handle.className = 'nc-handle';
            handle.title = 'Glisser pour déplacer';
            handle.textContent = '⠿ ' + (block.dataset.label || labels[block.dataset.type] || block.dataset.type);
            tools.append(handle);
            // Un bloc du site n'existe qu'une fois et un bloc indispensable ne se retire pas
            const actions = [['up', '↑', 'Monter'], ['down', '↓', 'Descendre'], ['copy', '⧉', 'Dupliquer'], ['delete', '✕', 'Supprimer']]
                .filter(([action]) => !(action === 'copy' && block.dataset.type === 'widget') && !(action === 'delete' && block.dataset.required));
            for (const [action, text, title] of actions) {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = text;
                button.title = title;
                button.setAttribute('aria-label', title);
                button.addEventListener('click', (event) => {
                    event.stopPropagation();
                    send({ type: 'action', action, index });
                });
                tools.append(button);
            }
            block.prepend(tools);
            if (block.dataset.condition) {
                const condition = document.createElement('div');
                condition.className = 'nc-condition';
                condition.textContent = block.dataset.condition;
                block.append(condition);
            }
        }
    }

    // ---- Glisser-deposer ---------------------------------------------------------------------------------------

    function enableSorting() {
        if (!window.Sortable) return;
        Sortable.create(documentRoot, {
            draggable: '.nc-block', handle: '.nc-handle', animation: 150,
            onEnd: (event) => {
                if (event.oldDraggableIndex !== event.newDraggableIndex) send({ type: 'move', from: event.oldDraggableIndex, to: event.newDraggableIndex });
            },
        });
    }

    /** Bloc depose depuis la palette (type propre, voir editor.js) : place selon la hauteur du pointeur, montre par un trait. */
    const PALETTE_TYPE = 'application/x-nc-block';
    const marker = document.createElement('div');
    marker.className = 'nc-drop-marker';

    function dropIndex(y) {
        const list = blocks();
        for (let i = 0; i < list.length; i++) {
            const box = list[i].getBoundingClientRect();
            if (y < box.top + box.height / 2) return i;
        }
        return list.length;
    }

    document.addEventListener('dragover', (event) => {
        if (!editable || !event.dataTransfer.types.includes(PALETTE_TYPE)) return;
        event.preventDefault();
        const index = dropIndex(event.clientY);
        const list = blocks();
        if (index < list.length) list[index].before(marker); else documentRoot.append(marker);
    });
    document.addEventListener('dragleave', (event) => {
        if (!event.relatedTarget) marker.remove();
    });
    document.addEventListener('drop', (event) => {
        const blockType = event.dataTransfer.getData(PALETTE_TYPE);
        marker.remove();
        if (!editable || !blockType) return;
        event.preventDefault();
        send({ type: 'add', blockType, index: dropIndex(event.clientY) });
    });

    // ---- Messages de l'editeur ----------------------------------------------------------------------------------

    window.addEventListener('message', (event) => {
        if (event.source !== window.parent || !event.data || !event.data.nc) return;
        const message = event.data;
        if (message.type === 'init') {
            labels = message.labels;
            editable = message.editable;
            document.body.classList.toggle('nc-editing', editable);
            if (editable) {
                addTools();
                enableSorting();
                select(message.selected, false);
            }
            window.scrollTo(0, message.scroll || 0);
        } else if (message.type === 'select') {
            select(message.index, false);
        } else if (message.type === 'format') {
            const field = restoreSelection();
            if (!field) {
                send({ type: 'no-text' });
                return;
            }
            document.execCommand('styleWithCSS', false, true);
            document.execCommand(message.command, false, message.value ?? null);
            field.dispatchEvent(new Event('input', { bubbles: true }));
        }
    });

    send({ type: 'ready' });
})();
