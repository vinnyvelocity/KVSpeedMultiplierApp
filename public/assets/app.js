/* KVSpeed Multiplier — tiny, dependency-free interactions */
(() => {
    'use strict';

    const copyText = async (text) => {
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(text);
                return true;
            }
        } catch (error) {
            /* fall through to the legacy path */
        }

        const area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        let ok = false;
        try {
            ok = document.execCommand('copy');
        } catch (error) {
            ok = false;
        }
        document.body.removeChild(area);
        return ok;
    };

    document.addEventListener('click', async (event) => {
        const dismiss = event.target.closest('[data-dismiss]');
        if (dismiss) {
            const flash = dismiss.closest('.flash');
            if (flash) {
                flash.remove();
            }
            return;
        }

        const confirmTarget = event.target.closest('[data-confirm]');
        if (confirmTarget && !window.confirm(confirmTarget.dataset.confirm || 'Are you sure?')) {
            event.preventDefault();
            return;
        }

        const copyButton = event.target.closest('[data-copy]');
        if (copyButton) {
            const selector = copyButton.dataset.copy;
            const target = selector ? document.querySelector(selector) : null;
            const text = target ? (target.value !== undefined ? target.value : target.textContent) : '';
            const original = copyButton.innerHTML;
            const label = copyButton.dataset.label || 'Copy';

            const ok = await copyText((text || '').trim());
            copyButton.textContent = ok ? 'Copied' : 'Press ⌘C';
            setTimeout(() => {
                copyButton.innerHTML = original;
                copyButton.dataset.label = label;
            }, 1500);
        }
    });

    // Slow server actions get an honest busy state and cannot double-submit.
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('button[type="submit"]:not(:disabled)');
            if (!button || !button.dataset.busyLabel) {
                return;
            }
            button.dataset.originalHtml = button.innerHTML;
            button.disabled = true;
            button.textContent = button.dataset.busyLabel;
        });
    });

    window.addEventListener('pageshow', () => {
        document.querySelectorAll('button[data-original-html]').forEach((button) => {
            button.innerHTML = button.dataset.originalHtml;
            button.disabled = false;
            delete button.dataset.originalHtml;
        });
    });

    // Preset buttons fill the prompt and remember which lens was used.
    document.querySelectorAll('[data-run-form]').forEach((form) => {
        const prompt = form.querySelector('[name="prompt"]');
        const presetId = form.querySelector('[name="preset_id"]');
        const presetLabel = form.querySelector('[name="preset_label"]');
        const buttons = form.querySelectorAll('[data-preset]');

        buttons.forEach((button) => {
            button.addEventListener('click', () => {
                buttons.forEach((other) => other.classList.remove('is-active'));
                button.classList.add('is-active');
                if (prompt) {
                    prompt.value = button.dataset.prompt || '';
                    prompt.focus({ preventScroll: true });
                }
                if (presetId) {
                    presetId.value = button.dataset.preset || '0';
                }
                if (presetLabel) {
                    presetLabel.value = button.dataset.label || 'Custom plan';
                }
            });
        });
    });

    // Model catalogue: search + sort, entirely client-side.
    const browser = document.querySelector('[data-model-browser]');
    if (browser) {
        const tbody = browser.querySelector('tbody');
        const rows = tbody ? Array.from(tbody.querySelectorAll('[data-model-row]')) : [];
        const search = browser.querySelector('[data-model-search]');
        const count = browser.querySelector('[data-model-count]');
        const sortButtons = Array.from(browser.querySelectorAll('[data-model-sort]'));
        let sort = 'az';

        const countLabel = (visible) => {
            if (!count) {
                return;
            }
            count.textContent = visible === rows.length
                ? String(rows.length)
                : `${visible} of ${rows.length}`;
        };

        const applyFilter = () => {
            const query = (search && search.value ? search.value : '').trim().toLowerCase();
            let visible = 0;
            rows.forEach((row) => {
                const haystack = row.dataset.search || row.dataset.name || '';
                const match = query === '' || haystack.includes(query);
                row.hidden = !match;
                if (match) {
                    visible += 1;
                }
            });
            countLabel(visible);
        };

        const applySort = (mode) => {
            if (!tbody || rows.length === 0) {
                return;
            }
            const sorted = [...rows].sort((a, b) => {
                const nameA = a.dataset.name || '';
                const nameB = b.dataset.name || '';
                if (mode === 'newest') {
                    return (Number(b.dataset.created) - Number(a.dataset.created)) || nameA.localeCompare(nameB);
                }
                if (mode === 'free') {
                    return (Number(b.dataset.free) - Number(a.dataset.free)) || nameA.localeCompare(nameB);
                }
                return nameA.localeCompare(nameB);
            });
            sorted.forEach((row) => tbody.appendChild(row));
            applyFilter();
        };

        sortButtons.forEach((button) => {
            button.addEventListener('click', () => {
                sort = button.dataset.modelSort || 'az';
                sortButtons.forEach((other) => other.classList.toggle('is-active', other === button));
                applySort(sort);
            });
        });

        if (search) {
            search.addEventListener('input', applyFilter);
        }

        applySort(sort);
    }

    // On mobile, selecting a nav item should close the drawer.
    document.querySelectorAll('.sidebar .nav-link').forEach((link) => {
        link.addEventListener('click', () => {
            const toggle = document.getElementById('nav-toggle');
            if (toggle && toggle.checked) {
                toggle.checked = false;
            }
        });
    });
})();
