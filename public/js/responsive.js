/*
 * SIGES — responsive helpers (no dependency).
 *  - List tables become cards on phones: each cell gets the title of its column (data-label).
 *  - Tables that are not in a scroll container get one, so they never widen the page.
 *  - The drawer menu closes with Escape, on the backdrop, and when a page is chosen.
 */
(function () {
    'use strict';

    function labelTable(table) {
        if (table.dataset.responsive || table.classList.contains('tt') || table.classList.contains('no-stack')) return;
        table.dataset.responsive = '1';
        const head = table.tHead;
        if (!head) { table.classList.add('stack-plain'); return; }
        const rows = head.rows;
        // Only simple tables (one header row, no merged header cells) can be stacked reliably.
        if (rows.length !== 1 || [...rows[0].cells].some(c => c.colSpan > 1)) return;
        const labels = [...rows[0].cells].map(c => c.textContent.trim().replace(/\s+/g, ' '));
        if (labels.filter(Boolean).length < 2) return;
        [...table.tBodies].forEach(body => [...body.rows].forEach(tr => {
            let col = 0;
            [...tr.cells].forEach(td => {
                if (td.colSpan === 1 && labels[col] && !td.hasAttribute('data-label')) td.setAttribute('data-label', labels[col]);
                col += td.colSpan;
            });
        }));
        table.classList.add('stack-sm');
    }

    function wrapTable(table) {
        if (table.closest('.table-wrap, .table-scroll')) return;
        const wrap = document.createElement('div');
        wrap.className = 'table-scroll';
        table.parentNode.insertBefore(wrap, table);
        wrap.appendChild(wrap.ownerDocument.adoptNode(table));
    }

    // Icon-only list actions: their (hidden) label becomes the tooltip.
    function titleActions(root) {
        root.querySelectorAll('td.row-actions .btn').forEach(btn => {
            const label = btn.textContent.trim().replace(/\s+/g, ' ');
            if (label && !btn.title) btn.title = label;
        });
    }

    function enhance(root) {
        titleActions(root);
        root.querySelectorAll('.list-card table, table.stack').forEach(labelTable);
        root.querySelectorAll('.content table').forEach(wrapTable);
    }

    function closeNav() {
        document.body.classList.remove('nav-open');
        const toggle = document.querySelector('.menu-toggle');
        if (toggle) toggle.setAttribute('aria-expanded', 'false');
    }

    document.addEventListener('DOMContentLoaded', function () {
        enhance(document);

        const toggle = document.querySelector('.menu-toggle');
        if (toggle) {
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-controls', 'sidebar');
            toggle.addEventListener('click', () => toggle.setAttribute('aria-expanded', document.body.classList.contains('nav-open') ? 'true' : 'false'));
        }
        document.addEventListener('keydown', e => { if (e.key === 'Escape') closeNav(); });
        document.querySelectorAll('.sidebar a[href]').forEach(a => a.addEventListener('click', closeNav));
        const backdrop = document.querySelector('.side-backdrop');
        if (backdrop) backdrop.addEventListener('click', closeNav);
        // Back to the desktop layout: the drawer state is dropped.
        matchMedia('(min-width: 901px)').addEventListener('change', e => { if (e.matches) closeNav(); });
    });

    window.SigesResponsive = { enhance };
})();
