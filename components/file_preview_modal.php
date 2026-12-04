<?php


?>


<div class="modal fade" id="filePreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="filePreviewTitle">Preview</h5>
                <div class="d-flex gap-2">
                    <a class="btn btn-sm btn-outline-secondary" id="filePreviewOpenNewTab" href="#" target="_blank"
                        rel="noopener noreferrer">
                        <i class="fas fa-up-right-from-square me-1"></i>Buka di tab baru
                    </a>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body bg-light">
                <div class="ratio ratio-16x9 d-none" id="filePreviewIframeWrap">
                    <iframe id="filePreviewIframe" title="Preview Dokumen" style="border:0;" loading="lazy"></iframe>
                </div>
                <div class="text-center d-none" id="filePreviewImgWrap">
                    <img id="filePreviewImg" alt="Preview" class="img-fluid rounded shadow-sm"
                        style="max-height: 75vh; object-fit: contain;">
                </div>
                <div class="alert alert-warning mb-0 d-none" id="filePreviewUnsupported">
                    File ini tidak bisa dipreview di halaman. Silakan klik "Buka di tab baru".
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const modalEl = document.getElementById('filePreviewModal');
        if (!modalEl) return;
        if (typeof bootstrap === 'undefined' || !bootstrap.Modal) return;

        const titleEl = document.getElementById('filePreviewTitle');
        const openNewTabEl = document.getElementById('filePreviewOpenNewTab');

        const iframeWrap = document.getElementById('filePreviewIframeWrap');
        const iframeEl = document.getElementById('filePreviewIframe');
        const imgWrap = document.getElementById('filePreviewImgWrap');
        const imgEl = document.getElementById('filePreviewImg');
        const unsupportedEl = document.getElementById('filePreviewUnsupported');

        function resetPreview() {
            if (iframeEl) iframeEl.removeAttribute('src');
            if (imgEl) imgEl.removeAttribute('src');
            iframeWrap?.classList.add('d-none');
            imgWrap?.classList.add('d-none');
            unsupportedEl?.classList.add('d-none');
        }

        function getExt(url) {
            const clean = (url || '').split('#')[0].split('?')[0];
            const m = clean.match(/\.([a-z0-9]+)$/i);
            return m ? m[1].toLowerCase() : '';
        }

        document.addEventListener('click', function (e) {
            const link = e.target.closest('a.js-preview-file');
            if (!link) return;
            e.preventDefault();

            const url = link.getAttribute('href') || '';
            const label = link.getAttribute('data-title') || 'Preview';

            if (titleEl) titleEl.textContent = label;
            if (openNewTabEl) openNewTabEl.setAttribute('href', url);

            resetPreview();
            const ext = getExt(url);

            const isImage = ['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(ext);
            const isPdf = ext === 'pdf';

            if (isImage) {
                imgWrap?.classList.remove('d-none');
                if (imgEl) imgEl.src = url;
            } else if (isPdf) {
                iframeWrap?.classList.remove('d-none');
                if (iframeEl) iframeEl.src = url;
            } else {
                unsupportedEl?.classList.remove('d-none');
            }

            const parentModal = link.closest('.modal.show');
            if (parentModal && parentModal !== modalEl) {
                const parentInst = bootstrap.Modal.getInstance(parentModal);
                parentInst?.hide();
            }

            const previewInst = bootstrap.Modal.getOrCreateInstance(modalEl);
            
            setTimeout(() => previewInst.show(), parentModal ? 250 : 0);
        });

        modalEl.addEventListener('hidden.bs.modal', resetPreview);
    })();
</script>
