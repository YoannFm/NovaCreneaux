/*
 * Editeur visuel des modeles (Admin > Modeles). L'etat du modele (objet, style, blocs) vit ici ; le serveur le
 * normalise et le dessine (route preview), affiche dans un cadre ou canvas.js gere selection, glisser-deposer et
 * saisie du texte. Les deux cotes se parlent par messages.
 */
(() => {
    const root = document.getElementById('document-editor');
    if (!root) return;

    const config = JSON.parse(document.getElementById('document-editor-config').textContent);
    const schema = config.schema;
    let csrf = document.querySelector('meta[name="csrf-token"]').content;
    const frame = root.querySelector('[data-canvas]');
    const panel = root.querySelector('[data-panel]');
    const subject = root.querySelector('#nc-subject');
    const status = root.querySelector('[data-status]');

    const state = { design: clone(config.design), selected: null, mode: 'edit', dirty: false };
    const history = { past: [], future: [], lastKey: null, lastTime: 0 };
    let previewTimer = null;
    let previewRequest = 0;
    let scrollY = 0;
    let variableTarget = null; // dernier champ de texte du panneau (ou l'objet) qui a eu le focus
    let textVersion = 0; // augmente a chaque saisie dans le document : un apercu demande avant est perime

    function clone(value) {
        return JSON.parse(JSON.stringify(value));
    }

    function el(tag, attributes = {}, children = []) {
        const node = document.createElement(tag);
        for (const [key, value] of Object.entries(attributes)) {
            if (key === 'text') node.textContent = value;
            else if (key.startsWith('on')) node.addEventListener(key.slice(2), value);
            else if (value !== false && value !== null && value !== undefined) node.setAttribute(key, value === true ? '' : value);
        }
        for (const child of [].concat(children)) if (child) node.append(child);
        return node;
    }

    // ---- Historique et modifications --------------------------------------------------------------------------

    /**
     * Applique une modification. $key regroupe les modifications rapides d'un meme reglage (curseur, saisie) en un
     * seul pas d'annulation. $redraw : redessiner le document (faux pour le texte saisi dans le document lui-meme).
     */
    function change(mutate, { key = null, redraw = true, panel: refreshPanel = true } = {}) {
        const now = Date.now();
        if (!(key && key === history.lastKey && now - history.lastTime < 1000)) {
            history.past.push(clone(state.design));
            if (history.past.length > 100) history.past.shift();
        }
        history.future = [];
        history.lastKey = key;
        history.lastTime = now;
        mutate(state.design);
        setDirty(true);
        if (refreshPanel) renderPanel();
        if (redraw) {
            renderPalette();
            schedulePreview();
        }
    }

    function undo(redo = false) {
        const from = redo ? history.future : history.past;
        const to = redo ? history.past : history.future;
        if (!from.length) return;
        to.push(clone(state.design));
        state.design = from.pop();
        history.lastKey = null;
        if (state.selected !== null && state.selected >= state.design.blocks.length) state.selected = null;
        setDirty(true);
        syncSubject();
        renderPanel();
        renderPalette();
        schedulePreview(0);
    }

    function setDirty(dirty) {
        state.dirty = dirty;
        status.textContent = dirty ? 'Modifications non enregistrées' : '';
    }

    window.addEventListener('beforeunload', (event) => {
        if (state.dirty) event.preventDefault();
    });

    // ---- Rendu du document -------------------------------------------------------------------------------------

    function schedulePreview(delay = 250) {
        clearTimeout(previewTimer);
        previewTimer = setTimeout(preview, delay);
    }

    const ERRORS = {
        419: 'La session a expiré : reconnectez-vous dans un autre onglet, puis recommencez ici (le modèle en cours est gardé).',
        429: 'Trop de demandes en peu de temps : attendez une minute.',
    };

    /**
     * Envoi au serveur. Un jeton de formulaire expire (419, page restee longtemps ouverte) est renouvele en relisant la
     * page, puis l'envoi est refait une fois : le modele en cours n'est jamais perdu.
     */
    function post(url, data, method = 'POST', retried = false) {
        const body = new FormData();
        for (const [key, value] of Object.entries(data)) body.append(key, value);
        if (method !== 'POST') body.append('_method', method);
        return fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body })
            .then(async (response) => {
                if (response.status === 419 && !retried && await refreshCsrf()) return post(url, data, method, true);
                const json = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(ERRORS[response.status] || json.message || 'Le serveur a refusé la demande.');
                return json;
            });
    }

    /** Relit le jeton de formulaire sur la page de l'editeur ; faux si la session est fermee (page de connexion). */
    function refreshCsrf() {
        return fetch(window.location.href, { headers: { 'Accept': 'text/html' } })
            .then((response) => response.ok && !response.redirected ? response.text() : '')
            .then((html) => {
                const token = new DOMParser().parseFromString(html, 'text/html').querySelector('meta[name="csrf-token"]')?.content;
                if (token) csrf = token;
                return !!token;
            })
            .catch(() => false);
    }

    function preview() {
        const request = ++previewRequest;
        const version = textVersion;
        post(config.urls.preview, { design: JSON.stringify(state.design), mode: state.mode })
            .then((json) => {
                if (request !== previewRequest) return; // une demande plus recente est partie
                // Texte saisi pendant la demande : ce rendu l'effacerait a l'ecran, on redemande avec le texte a jour
                if (version !== textVersion) return schedulePreview(0);
                try { scrollY = frame.contentWindow.scrollY; } catch (e) { scrollY = 0; }
                frame.srcdoc = json.html;
            })
            .catch((error) => toast(error.message, 'danger'));
    }

    function send(message) {
        frame.contentWindow?.postMessage(Object.assign({ nc: true }, message), '*');
    }

    window.addEventListener('message', (event) => {
        if (event.source !== frame.contentWindow || !event.data || !event.data.nc) return;
        const message = event.data;
        const blocks = state.design.blocks;
        switch (message.type) {
            case 'ready':
                send({
                    type: 'init', selected: state.selected, scroll: scrollY, editable: state.mode === 'edit',
                    labels: Object.fromEntries(Object.entries(schema.blocks).map(([key, block]) => [key, block.label])),
                });
                break;
            case 'focus':
                variableTarget = null; // la prochaine variable ira dans le texte du document
                break;
            case 'select':
                state.selected = message.index;
                renderPanel();
                break;
            case 'text':
                textVersion++;
                if (blocks[message.index]) {
                    change((design) => { design.blocks[message.index].props[message.field] = message.html; },
                        { key: 'text-' + message.index + message.field, redraw: false, panel: false });
                }
                break;
            case 'move':
                moveBlock(message.from, message.to);
                break;
            case 'add':
                addBlock(message.blockType, message.index);
                break;
            case 'action':
                blockAction(message.action, message.index);
                break;
            case 'undo':
                undo(message.redo);
                break;
            case 'save':
                commands.save();
                break;
            case 'no-text':
                toast('Cliquez d\'abord dans un texte du document (ou sélectionnez des mots).', 'warning');
                break;
        }
    });

    // ---- Blocs ----------------------------------------------------------------------------------------------

    /** Explication d'un bloc du site (formulaire, creneaux...), commune a tous : la page les declare sans explication. */
    const BLOCK_HELP_SITE = schema.blocks.widget?.help ?? '';

    /** Type des donnees glissees depuis la palette (le canevas ignore tout autre glisser : texte, deplacement d'un bloc). */
    const PALETTE_TYPE = 'application/x-nc-block';

    /** Bloc de la palette : un type de bloc, ou `widget:nom` pour un bloc du site d'une page. */
    function addBlock(item, index) {
        const [type, widget] = item.split(':');
        const defaults = widget ? schema.widgets[widget]?.defaults : schema.blocks[type]?.defaults;
        if (!defaults || (widget && hasWidget(widget))) return;
        const position = index ?? (state.selected === null ? state.design.blocks.length : state.selected + 1);
        change((design) => design.blocks.splice(position, 0, { type, props: clone(defaults) }));
        state.selected = position;
        renderPanel();
    }

    function hasWidget(name) {
        return state.design.blocks.some((block) => block.type === 'widget' && block.props.widget === name);
    }

    /** Description d'un bloc pour le panneau : libelle, icone et reglages (ceux d'un bloc du site viennent de la page). */
    function blockInfo(block) {
        const info = schema.blocks[block.type];
        const widget = block.type === 'widget' ? schema.widgets[block.props.widget] : null;
        if (!widget) return info;

        return { label: widget.label, icon: widget.icon, help: BLOCK_HELP_SITE, required: widget.required, widget: true,
            fields: widget.fields.concat(info.fields.filter((field) => field.key !== 'widget')) };
    }

    function moveBlock(from, to) {
        const blocks = state.design.blocks;
        if (from === to || to < 0 || to >= blocks.length) return;
        change((design) => design.blocks.splice(to, 0, design.blocks.splice(from, 1)[0]));
        state.selected = to;
        renderPanel();
    }

    function blockAction(action, index) {
        if (!state.design.blocks[index]) return;
        if (action === 'up') moveBlock(index, index - 1);
        else if (action === 'down') moveBlock(index, index + 1);
        else if (action === 'copy') {
            if (blockInfo(state.design.blocks[index]).widget) return toast('Un bloc du site n\'existe qu\'une fois par page.', 'warning');
            change((design) => design.blocks.splice(index + 1, 0, clone(design.blocks[index])));
            state.selected = index + 1;
            renderPanel();
        } else if (action === 'delete') {
            if (blockInfo(state.design.blocks[index]).required) return toast('Ce bloc est indispensable à la page : déplacez-le ou changez son apparence.', 'warning');
            change((design) => design.blocks.splice(index, 1));
            state.selected = null;
            renderPanel();
        }
    }

    /** Palette : les blocs libres, puis les blocs du site que la page n'affiche pas encore. */
    function renderPalette() {
        const palette = root.querySelector('[data-palette]');
        const item = (key, block) => el('button', {
            type: 'button', class: 'nc-palette-item', draggable: 'true', title: block.help || BLOCK_HELP_SITE,
            ondragstart: (event) => event.dataTransfer.setData(PALETTE_TYPE, key),
            onclick: () => addBlock(key),
        }, [el('i', { class: 'bi ' + block.icon }), el('span', { text: block.label })]);
        palette.replaceChildren(...Object.entries(schema.blocks).filter(([type]) => type !== 'widget').map(([type, block]) => item(type, block)));
        const missing = Object.entries(schema.widgets).filter(([name]) => !hasWidget(name));
        if (missing.length) {
            palette.append(el('div', { class: 'small fw-semibold text-muted mt-3 mb-1', text: 'Blocs du site' }),
                ...missing.map(([name, widget]) => item('widget:' + name, widget)));
        }
    }

    // ---- Panneau des reglages --------------------------------------------------------------------------------

    function renderPanel() {
        panel.replaceChildren();
        const block = state.selected === null ? null : state.design.blocks[state.selected];
        if (state.mode !== 'edit') {
            panel.append(el('p', { class: 'text-muted small mb-0', text: 'Aperçu avec des exemples : revenez sur « Construire » pour modifier le document.' }));
            return;
        }
        if (!block) {
            panel.append(el('div', { class: 'd-flex align-items-center mb-2' }, [
                el('h2', { class: 'h6 mb-0', text: 'Document' }),
            ]), el('p', { class: 'small text-muted', text: 'Cliquez sur un bloc du document pour le régler. Ces réglages s\'appliquent à tout le document.' }));
            renderFields(schema.style, state.design.style, (key, value, live) => change((design) => { design.style[key] = value; }, { key: 'style-' + key, panel: !live }));
            return;
        }

        const info = blockInfo(block);
        const index = state.selected;
        panel.append(el('div', { class: 'd-flex align-items-center gap-1 mb-3 flex-wrap' }, [
            el('h2', { class: 'h6 mb-0 me-auto' }, [el('i', { class: 'bi ' + info.icon + ' me-1' }), info.label]),
            actionButton('arrow-up', 'Monter', () => blockAction('up', index), index === 0),
            actionButton('arrow-down', 'Descendre', () => blockAction('down', index), index === state.design.blocks.length - 1),
            actionButton('copy', 'Dupliquer', () => blockAction('copy', index), !!info.widget),
            actionButton('trash', 'Supprimer', () => blockAction('delete', index), !!info.required, 'btn-outline-danger'),
            actionButton('x-lg', 'Fermer : réglages du document', () => { state.selected = null; send({ type: 'select', index: null }); renderPanel(); }),
        ]));
        if (info.help) {
            panel.append(el('p', { class: 'small text-muted', text: info.help }));
        }
        if (info.required) {
            panel.append(el('p', { class: 'small text-muted', text: 'Bloc indispensable à la page : il peut être déplacé et mis en forme, pas retiré.' }));
        }
        if (info.fields.some((field) => field.type === 'rich')) {
            panel.append(el('p', { class: 'small text-muted', text: 'Le texte de ce bloc s\'écrit directement dans le document.' }));
        }
        renderFields(info.fields, block.props, (key, value, live) => change((design) => { design.blocks[index].props[key] = value; }, { key: 'block-' + index + key, panel: !live }));
    }

    function actionButton(icon, label, onclick, disabled = false, style = 'btn-outline-secondary') {
        return el('button', { type: 'button', class: 'btn btn-sm ' + style, title: label, 'aria-label': label, disabled, onclick }, el('i', { class: 'bi bi-' + icon }));
    }

    const openGroups = new Set();
    const closedGroups = new Set();

    /** Reglages groupes (Contenu, Texte, Fond et bordure...) ; le premier groupe est ouvert. */
    function renderFields(fields, values, onChange) {
        const groups = {};
        for (const field of fields) {
            if (field.type === 'rich') continue;
            if (field.key === 'show_when' && !values.show_if) continue;
            (groups[field.group] ??= []).push(field);
        }
        Object.entries(groups).forEach(([group, list], position) => {
            // Un groupe ouvert le reste quand le panneau se redessine (apres chaque reglage) ; le premier est ouvert d'abord
            const open = openGroups.has(group) || (position === 0 && !closedGroups.has(group));
            const details = el('details', { class: 'nc-group', open }, el('summary', { text: group }));
            if (schema.groups[group]) details.append(el('p', { class: 'small text-muted mb-2', text: schema.groups[group] }));
            details.addEventListener('toggle', () => {
                (details.open ? openGroups : closedGroups).add(group);
                (details.open ? closedGroups : openGroups).delete(group);
            });
            for (const field of list) details.append(renderField(field, values, onChange));
            panel.append(details);
        });
    }

    function renderField(field, values, onChange) {
        const id = 'nc-field-' + field.key;
        const value = values[field.key];
        const wrap = el('div', { class: 'mb-2' });
        const label = el('label', { class: 'form-label small mb-1', for: id, text: field.label });
        const set = (newValue, live = false) => onChange(field.key, newValue, live);

        switch (field.type) {
            case 'toggle':
                wrap.className = 'form-check form-switch mb-2';
                wrap.append(el('input', { class: 'form-check-input', type: 'checkbox', id, checked: !!value, onchange: (e) => set(e.target.checked) }),
                    el('label', { class: 'form-check-label small', for: id, text: field.label }));
                return wrap;
            case 'number':
                wrap.append(label, numberInput(id, field, value, set));
                return wrap;
            case 'color':
                wrap.append(label, colorInput(id, field, value, set));
                return wrap;
            case 'select':
            case 'font':
            case 'variable':
            case 'dataset':
                wrap.append(label, selectInput(id, field, value, set));
                return wrap;
            case 'text':
                wrap.append(label, el('input', {
                    type: 'text', class: 'form-control form-control-sm', id, value: value ?? '', maxlength: 500,
                    oninput: (e) => set(e.target.value, true), onfocus: (e) => { variableTarget = e.target; }, 'data-variable-target': true,
                }));
                return wrap;
            case 'columns':
                wrap.append(label, columnsInput(values, value, set));
                return wrap;
            case 'image':
            case 'images':
                wrap.append(label, imageInput(field.type === 'images', value, set));
                return wrap;
        }
        return wrap;
    }

    function numberInput(id, field, value, set) {
        const min = field.options.min ?? 0;
        const max = field.options.max ?? 100;
        const number = el('input', { type: 'number', class: 'form-control form-control-sm nc-number', id, min, max, step: 1, value });
        const range = el('input', { type: 'range', class: 'form-range', min, max, step: 1, value, 'aria-label': field.label });
        const apply = (raw, source) => {
            const parsed = Math.max(min, Math.min(max, parseInt(raw, 10)));
            if (Number.isNaN(parsed)) return;
            (source === range ? number : range).value = parsed;
            set(parsed, true);
        };
        number.addEventListener('input', () => apply(number.value, number));
        range.addEventListener('input', () => apply(range.value, range));
        return el('div', { class: 'd-flex align-items-center gap-2' }, [range, number]);
    }

    /** Couleur : couleur principale, choisie, ou (selon le reglage) aucune / automatique. */
    function colorInput(id, field, value, set) {
        // Le style « primary » du document suit Parametres > E-mail ; un bloc « primary » suit la couleur principale du document
        const sitePrimary = field.group === 'Document' && field.key === 'primary';
        const siteColor = schema.kind === 'page' ? 'Accent du site (Paramètres > Apparence)' : 'Couleur des e-mails (Paramètres > E-mail)';
        const choices = { primary: sitePrimary ? siteColor : 'Couleur principale du document', custom: 'Autre couleur (à choisir à côté)' };
        choices.muted = 'Texte discret' + (schema.kind === 'page' ? ' (suit le thème)' : '');
        if (field.options.allow_empty) choices[''] = schema.kind === 'page' ? 'Celle du thème (clair ou sombre)' : 'Aucune (celle du document)';
        if (field.options.auto) choices.auto = 'Automatique (lisible)';
        const mode = /^#/.test(value) ? 'custom' : value;
        const picker = el('input', { type: 'color', class: 'form-control form-control-sm form-control-color', value: /^#/.test(value) ? value : '#333333', 'aria-label': field.label });
        const select = el('select', { class: 'form-select form-select-sm', id },
            Object.entries(choices).map(([key, text]) => el('option', { value: key, selected: key === mode, text })));
        const documentPrimary = /^#/.test(state.design.style.primary) ? state.design.style.primary : schema.primary;
        const primarySwatch = el('span', { class: 'nc-swatch', style: 'background:' + (sitePrimary ? schema.primary : documentPrimary), title: choices.primary });
        const refresh = () => {
            picker.hidden = select.value !== 'custom';
            primarySwatch.hidden = select.value !== 'primary';
        };
        select.addEventListener('change', () => { refresh(); set(select.value === 'custom' ? picker.value : select.value); });
        picker.addEventListener('input', () => set(picker.value, true));
        refresh();
        return el('div', { class: 'd-flex align-items-center gap-2' }, [select, picker, primarySwatch]);
    }

    function selectInput(id, field, value, set) {
        let options = field.options;
        if (field.type === 'font') options = Object.assign(field.options.allow_empty ? { '': schema.kind === 'page' ? 'Celle du site' : 'Celle du document' } : {}, schema.fonts);
        if (field.type === 'variable') options = Object.assign({ '': 'Toujours afficher' }, schema.variables);
        if (field.type === 'dataset') {
            options = { '': 'Choisir...' };
            for (const [key, dataset] of Object.entries(schema.datasets)) if (dataset.kind === field.options.kind) options[key] = dataset.label;
        }
        return el('select', { class: 'form-select form-select-sm', id, onchange: (e) => set(e.target.value) },
            Object.entries(options).map(([key, text]) => el('option', { value: key, selected: String(key) === String(value ?? ''), text })));
    }

    /** Colonnes d'un tableau : cochees = affichees, fleches = ordre. */
    function columnsInput(values, chosen, set) {
        const available = schema.datasets[values.dataset]?.columns ?? {};
        if (!Object.keys(available).length) return el('p', { class: 'small text-muted mb-0', text: 'Choisissez d\'abord les données.' });
        const order = chosen.concat(Object.keys(available).filter((key) => !chosen.includes(key)));
        const list = el('div', { class: 'nc-columns' });
        order.forEach((key, position) => {
            const shown = chosen.includes(key);
            const toggle = () => set(shown ? chosen.filter((c) => c !== key) : chosen.concat(key));
            const move = (delta) => {
                const next = chosen.slice();
                const from = next.indexOf(key);
                if (from + delta < 0 || from + delta >= next.length) return;
                next.splice(from + delta, 0, next.splice(from, 1)[0]);
                set(next);
            };
            list.append(el('div', { class: 'd-flex align-items-center gap-1' }, [
                el('input', { class: 'form-check-input mt-0', type: 'checkbox', id: 'nc-col-' + key, checked: shown, onchange: toggle }),
                el('label', { class: 'small flex-grow-1', for: 'nc-col-' + key, text: available[key] }),
                shown ? actionButton('chevron-up', 'Avant', () => move(-1), position === 0) : null,
                shown ? actionButton('chevron-down', 'Après', () => move(1), position === chosen.length - 1) : null,
            ]));
        });
        return list;
    }

    // ---- Images (bloc Image, fond de page) ---------------------------------------------------------------------

    let library = null; // images envoyees : [{name, url}], lues au premier besoin

    function loadLibrary() {
        if (library) return Promise.resolve(library);
        return fetch(config.urls.images, { headers: { 'Accept': 'application/json' } })
            .then((response) => response.json()).then((json) => (library = json.images));
    }

    /**
     * Choix d'une image (ou de plusieurs, dans l'ordre des clics : diaporama) parmi celles envoyees, envoi d'une
     * nouvelle image, suppression d'une image.
     */
    function imageInput(multiple, value, set) {
        const chosen = multiple ? (value || []).slice() : (value ? [value] : []);
        const box = el('div', { class: 'nc-images' });
        const grid = el('div', { class: 'nc-images-grid' }, el('span', { class: 'small text-muted', text: 'Chargement...' }));
        const upload = el('input', { type: 'file', accept: 'image/jpeg,image/png,image/gif,image/webp', class: 'form-control form-control-sm', 'aria-label': 'Envoyer une image' });
        const draw = () => {
            grid.replaceChildren(...library.map((image) => {
                const position = chosen.indexOf(image.name);
                const tile = el('button', {
                    type: 'button', class: 'nc-image-tile' + (position >= 0 ? ' active' : ''), title: position >= 0 ? 'Retirer' : 'Choisir',
                    onclick: () => {
                        if (position >= 0) chosen.splice(position, 1);
                        else if (multiple) chosen.push(image.name);
                        else chosen.splice(0, chosen.length, image.name);
                        set(multiple ? chosen.slice() : (chosen[0] || ''));
                        draw();
                    },
                }, [el('img', { src: image.url, alt: '' }), position >= 0 && multiple ? el('span', { class: 'nc-image-order', text: String(position + 1) }) : null]);
                const remove = el('button', {
                    type: 'button', class: 'nc-image-delete', title: 'Supprimer cette image du site', 'aria-label': 'Supprimer cette image du site',
                    onclick: () => {
                        if (!confirm('Supprimer cette image ? Elle disparaîtra de tous les modèles qui l\'utilisent.')) return;
                        post(config.urls.images + '/' + image.address, {}, 'DELETE').then((json) => {
                            library = json.images;
                            if (chosen.includes(image.name)) {
                                chosen.splice(chosen.indexOf(image.name), 1);
                                set(multiple ? chosen.slice() : '');
                            }
                            draw();
                        }).catch((error) => toast(error.message, 'danger'));
                    },
                }, el('i', { class: 'bi bi-x' }));
                return el('div', { class: 'nc-image-cell' }, [tile, remove]);
            }));
            if (!library.length) grid.append(el('span', { class: 'small text-muted', text: 'Aucune image : envoyez-en une ci-dessous.' }));
        };
        upload.addEventListener('change', () => {
            if (!upload.files[0]) return;
            post(config.urls.images, { image: upload.files[0] }).then((json) => {
                library = json.images;
                if (multiple) chosen.push(json.name); else chosen.splice(0, chosen.length, json.name);
                set(multiple ? chosen.slice() : json.name);
                upload.value = '';
                draw();
            }).catch((error) => toast(error.message, 'danger'));
        });
        loadLibrary().then(draw).catch(() => grid.replaceChildren(el('span', { class: 'small text-danger', text: 'Images indisponibles.' })));
        box.append(grid, upload, el('div', { class: 'form-text', text: multiple
            ? 'Cliquez sur les images dans l\'ordre du diaporama ; un clic sur une image choisie la retire.' : 'Cliquez sur une image pour la choisir, à nouveau pour la retirer. JPG, PNG, GIF ou WebP, 5 Mo au plus.' }));
        return box;
    }

    // ---- Mise en forme et variables -----------------------------------------------------------------------

    root.querySelectorAll('[data-format]').forEach((button) => {
        button.addEventListener('mousedown', (event) => event.preventDefault()); // garder la selection du document
        button.addEventListener('click', () => {
            const command = button.dataset.format;
            if (command === 'link') {
                const url = (window.prompt('Adresse du lien (https://..., mailto:..., tel:... ou une variable comme {{ lien }})', 'https://') || '').trim();
                if (/^(https?:|mailto:|tel:)/i.test(url) || /^\{\{\s*[a-z][a-z0-9_]*\s*\}\}$/.test(url)) send({ type: 'format', command: 'createLink', value: url });
                return;
            }
            send({ type: 'format', command });
        });
    });
    root.querySelector('[data-format-color]').addEventListener('change', (event) => send({ type: 'format', command: 'foreColor', value: event.target.value }));

    function renderVariables() {
        const menu = root.querySelector('[data-variables]');
        for (const [key, label] of Object.entries(schema.variables)) {
            menu.append(el('button', {
                type: 'button', class: 'dropdown-item', onmousedown: (event) => event.preventDefault(),
                onclick: () => insertVariable('{{ ' + key + ' }}'),
            }, [el('code', { text: '{{ ' + key + ' }}' }), el('span', { class: 'small text-muted ms-2', text: label })]));
        }
    }

    /** Une variable va dans le champ du panneau qui a eu le focus en dernier, sinon dans le texte du document. */
    function insertVariable(text) {
        if (variableTarget && document.body.contains(variableTarget)) {
            const input = variableTarget;
            const start = input.selectionStart ?? input.value.length;
            input.value = input.value.slice(0, start) + text + input.value.slice(input.selectionEnd ?? start);
            input.dispatchEvent(new Event('input'));
            input.focus();
            return;
        }
        send({ type: 'format', command: 'insertText', value: text });
    }

    // ---- Objet de l'e-mail -------------------------------------------------------------------------------------

    function syncSubject() {
        if (subject) subject.value = state.design.subject ?? '';
    }
    if (subject) {
        subject.addEventListener('input', () => change((design) => { design.subject = subject.value; }, { key: 'subject', redraw: false, panel: false }));
        subject.addEventListener('focus', () => { variableTarget = subject; });
    }

    // ---- Themes ----------------------------------------------------------------------------------------------

    function renderThemes(themes) {
        const menu = root.querySelector('[data-themes]');
        menu.replaceChildren(el('h6', { class: 'dropdown-header', text: 'Appliquer un thème (fond, police, couleurs)' }));
        for (const theme of themes) {
            const row = el('div', { class: 'd-flex align-items-center' }, [
                el('button', {
                    type: 'button', class: 'dropdown-item', onclick: () => change((design) => { Object.assign(design.style, clone(theme.style)); }),
                }, [el('span', { class: 'nc-swatch me-2', style: 'background:' + (schema.kind === 'pdf' ? theme.style.card_background : theme.style.background) }), theme.name]),
            ]);
            if (theme.saved) {
                row.append(actionButton('x', 'Supprimer le thème ' + theme.name, () => {
                    if (!confirm('Supprimer le thème « ' + theme.name + ' » ?')) return;
                    post(config.urls.themes + '/' + theme.id, {}, 'DELETE').then((json) => { renderThemes(json.themes); toast(json.message); })
                        .catch((error) => toast(error.message, 'danger'));
                }, false, 'btn-link text-danger'));
            }
            menu.append(row);
        }
        menu.append(el('div', { class: 'dropdown-divider' }), el('button', {
            type: 'button', class: 'dropdown-item', onclick: () => {
                const name = window.prompt('Nom du thème (style actuel du document)');
                if (!name) return;
                post(config.urls.themes, { name, design: JSON.stringify(state.design) })
                    .then((json) => { renderThemes(json.themes); toast(json.message); })
                    .catch((error) => toast(error.message, 'danger'));
            },
        }, [el('i', { class: 'bi bi-plus-lg me-2' }), 'Enregistrer le style actuel comme thème']));
    }

    // ---- Commandes -------------------------------------------------------------------------------------------

    const commands = {
        undo: () => undo(),
        redo: () => undo(true),
        save: () => post(config.urls.save, { design: JSON.stringify(state.design) }, 'PUT').then((json) => {
            state.design = json.design;
            setDirty(false);
            syncSubject();
            renderPanel();
            toast(json.message);
        }).catch((error) => toast(error.message, 'danger')),
        test: () => post(config.urls.test, { design: JSON.stringify(state.design) })
            .then((json) => toast(json.message)).catch((error) => toast(error.message, 'danger')),
        // PDF du modele en cours dans un nouvel onglet (formulaire classique : le navigateur affiche le fichier)
        pdf: () => {
            const form = el('form', { method: 'POST', action: config.urls.pdf, target: '_blank', hidden: true }, [
                el('input', { type: 'hidden', name: '_token', value: csrf }),
                el('input', { type: 'hidden', name: 'design', value: JSON.stringify(state.design) }),
            ]);
            document.body.append(form);
            form.submit();
            form.remove();
        },
        // Fichier du modele en cours (meme pas enregistre), avec ses images, a importer ailleurs. Telecharge par fetch :
        // un formulaire declencherait l'alerte « modifications non enregistrees » de la page
        export: () => {
            const body = new FormData();
            body.append('design', JSON.stringify(state.design));
            fetch(config.urls.export, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf }, body })
                .then(async (response) => {
                    if (!response.ok) throw new Error(ERRORS[response.status] || 'Export impossible.');
                    const name = /filename="([^"]+)"/.exec(response.headers.get('Content-Disposition') || '')?.[1] || 'modele.json';
                    const link = el('a', { href: URL.createObjectURL(await response.blob()), download: name, hidden: true });
                    document.body.append(link);
                    link.click();
                    link.remove();
                    URL.revokeObjectURL(link.href);
                }).catch((error) => toast(error.message, 'danger'));
        },
        // Modele d'un fichier exporte : il remplace celui de l'editeur (annulable), a enregistrer ensuite
        import: () => {
            const input = el('input', { type: 'file', accept: '.json,application/json', hidden: true });
            input.addEventListener('change', () => {
                if (!input.files.length) return;
                post(config.urls.import, { file: input.files[0] }).then((json) => {
                    change((design) => { Object.keys(design).forEach((key) => delete design[key]); Object.assign(design, json.design); });
                    state.selected = null;
                    syncSubject();
                    renderPanel();
                    toast(json.message);
                }).catch((error) => toast(error.message, 'danger')).finally(() => input.remove());
            });
            document.body.append(input);
            input.click();
        },
        'apply-all': () => {
            if (!confirm('Donner cette apparence (fond, police, couleurs) à tous les modèles du même genre ? Leur contenu et leur mise en page ne changent pas.')) return;
            post(config.urls.applyAll, { design: JSON.stringify(state.design) }).then((json) => toast(json.message)).catch((error) => toast(error.message, 'danger'));
        },
    };
    root.querySelectorAll('[data-command]').forEach((button) => button.addEventListener('click', () => commands[button.dataset.command]()));

    root.querySelectorAll('[data-mode]').forEach((button) => button.addEventListener('click', () => {
        state.mode = button.dataset.mode;
        root.querySelectorAll('[data-mode]').forEach((other) => other.classList.toggle('active', other === button));
        root.classList.toggle('nc-previewing', state.mode !== 'edit');
        renderPanel();
        schedulePreview(0);
    }));

    // Page du site : apercu sur ordinateur ou telephone, en clair ou en sombre (les couleurs vides suivent le theme)
    let previewTheme = 'light';
    let device = 'desktop';
    root.querySelectorAll('[data-device]').forEach((button) => button.addEventListener('click', () => {
        root.querySelectorAll('[data-device]').forEach((other) => other.classList.toggle('active', other === button));
        device = button.dataset.device;
        frame.closest('.nc-canvas').classList.toggle('nc-phone', device === 'phone');
        fitCanvas();
    }));

    /**
     * Page sur ordinateur : rendue a la largeur d'un ecran d'ordinateur puis reduite pour tenir dans le canevas (sinon
     * la page, etroite, se mettrait en page comme sur un telephone). Les clics restent justes : le navigateur tient
     * compte de la reduction.
     */
    const DESKTOP_WIDTH = 1280;
    function fitCanvas() {
        const canvas = frame.closest('.nc-canvas');
        if (schema.kind !== 'page' || device !== 'desktop' || canvas.clientWidth >= DESKTOP_WIDTH) {
            Object.assign(frame.style, { width: '', height: '', transform: '' });
            return;
        }
        const scale = canvas.clientWidth / DESKTOP_WIDTH;
        const height = canvas.clientHeight || window.innerHeight * 0.75;
        Object.assign(frame.style, { width: DESKTOP_WIDTH + 'px', height: (height / scale) + 'px', transform: 'scale(' + scale + ')', transformOrigin: '0 0' });
    }
    window.addEventListener('resize', fitCanvas);
    root.querySelectorAll('[data-theme-preview]').forEach((button) => button.addEventListener('click', () => {
        root.querySelectorAll('[data-theme-preview]').forEach((other) => other.classList.toggle('active', other === button));
        previewTheme = button.dataset.themePreview;
        applyPreviewTheme();
    }));
    function applyPreviewTheme() {
        if (schema.kind === 'page') frame.contentDocument?.documentElement.setAttribute('data-bs-theme', previewTheme);
    }
    frame.addEventListener('load', applyPreviewTheme);

    document.addEventListener('keydown', (event) => {
        if (!(event.ctrlKey || event.metaKey) || ['INPUT', 'TEXTAREA', 'SELECT'].includes(event.target.tagName)) return;
        const key = event.key.toLowerCase();
        if (key === 'z' || key === 'y') {
            event.preventDefault();
            undo(key === 'y' || event.shiftKey);
        } else if (key === 's') {
            event.preventDefault();
            commands.save();
        }
    });

    function toast(message, type = 'success') {
        const item = el('div', { class: 'alert alert-' + type + ' py-2 px-3 mb-2 shadow-sm', role: 'status', text: message });
        root.querySelector('[data-toasts]').append(item);
        setTimeout(() => item.remove(), 4000);
    }

    document.getElementById('document-reset')?.addEventListener('submit', () => setDirty(false));

    // Guide « Comment ça marche ? » : ouvert d'office a la premiere visite de l'editeur, sur cet appareil
    try {
        if (!localStorage.getItem('nc-editor-guide-seen')) {
            document.getElementById('nc-guide')?.classList.add('show');
            localStorage.setItem('nc-editor-guide-seen', '1');
        }
    } catch {
        // Stockage du navigateur indisponible (navigation privee) : le guide reste a ouvrir par son bouton
    }

    fitCanvas();
    renderPalette();
    renderVariables();
    renderThemes(config.themes);
    syncSubject();
    renderPanel();
    preview();
})();
