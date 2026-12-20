<div id="print-review-modal" hidden class="fixed inset-0 z-[100] bg-slate-950/70 p-3 md:p-6" role="dialog" aria-modal="true" aria-label="Xem trước khi in">
    <div class="mx-auto flex h-full max-w-6xl flex-col overflow-hidden rounded-xl bg-white shadow-2xl">
        <div class="flex items-center justify-between gap-3 border-b px-4 py-3">
            <strong>Xem trước bản in</strong>
            <div class="flex gap-2">
                <button type="button" data-print-review-print class="rounded-lg bg-blue-600 px-4 py-2 font-semibold text-white">In</button>
                <button type="button" data-print-review-close class="rounded-lg border px-4 py-2">Đóng</button>
            </div>
        </div>
        <iframe title="Nội dung xem trước khi in" class="min-h-0 flex-1 w-full" loading="lazy"></iframe>
    </div>
</div>
<script>
(() => {
    // Turbo có thể render lại partial này nhiều lần: chỉ gắn listener một lần,
    // còn modal/iframe được tìm lại tại thời điểm bấm.
    if (window.__printReviewBound) return;
    window.__printReviewBound = true;
    const modal = () => document.getElementById('print-review-modal');
    const frame = () => modal()?.querySelector('iframe');
    const close = () => {
        const m = modal();
        if (!m) return;
        m.hidden = true;
        frame()?.removeAttribute('src');
        document.body.style.overflow = '';
    };
    window.openPrintReview = (url) => {
        const m = modal();
        if (!m) return;
        const previewUrl = new URL(url, location.href);
        previewUrl.searchParams.delete('auto');
        frame().src = previewUrl.href;
        m.hidden = false;
        document.body.style.overflow = 'hidden';
    };
    document.addEventListener('click', event => {
        const m = modal();
        if (!m || m.hidden) return;
        if (event.target.closest('[data-print-review-print]')) {
            frame()?.contentWindow?.print();
        } else if (event.target.closest('[data-print-review-close]') || event.target === m) {
            close();
        }
    });
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && modal() && !modal().hidden) close(); });
    document.addEventListener('click', event => {
        const link = event.target.closest('a[href]');
        if (!link || link.hasAttribute('download') || link.dataset.noPrintReview !== undefined) return;
        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin || !(/\/(?:print|source-pdf)$/.test(url.pathname) || /\.pdf$/i.test(url.pathname))) return;
        event.preventDefault();
        window.openPrintReview(url.href);
    }, true);
    document.addEventListener('turbo:before-cache', close);
})();
</script>
