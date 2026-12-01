<div id="documentAttachmentPreview"
     class="fixed inset-0 z-[120] hidden items-center justify-center bg-white p-0"
     role="dialog"
     aria-modal="true"
     aria-labelledby="attachmentPreviewTitle">
    <div class="absolute inset-0 bg-white"
         data-preview-close></div>
    <section class="relative z-10 flex h-full w-full flex-col overflow-hidden bg-white text-slate-900">
        <header class="shrink-0 border-b border-slate-200 bg-white px-5 py-5 sm:px-8">
            <div class="mx-auto max-w-[1440px]">
                <button type="button" data-preview-close
                        class="mb-4 inline-flex items-center gap-2 text-sm font-medium text-blue-700 hover:text-blue-900">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    Back to document
                </button>
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span class="font-semibold text-blue-800" data-preview-document-number>Attachment preview</span>
                    <span class="rounded-full bg-blue-700 px-2.5 py-1 text-xs font-semibold text-white" data-preview-file-type>FILE</span>
                    <span class="inline-flex items-center gap-1 rounded-full border border-blue-200 px-2.5 py-1 text-xs font-medium text-blue-700">
                        <i class="fa-regular fa-circle-check" aria-hidden="true"></i>
                        Preview
                    </span>
                </div>
                <h2 id="attachmentPreviewTitle" class="mt-3 max-w-5xl break-words text-2xl font-bold leading-tight text-slate-950 sm:text-3xl"></h2>
                <p class="mt-2 text-sm text-slate-500" data-preview-subtitle>Legislative document attachment</p>
            </div>
        </header>

        <main class="min-h-0 flex-1 overflow-y-auto bg-slate-50">
            <div class="mx-auto grid min-h-full max-w-[1440px] grid-cols-1 gap-6 px-5 py-6 sm:px-8 lg:grid-cols-[minmax(0,1fr)_19rem]">
                <section class="min-w-0" aria-label="Document preview">
                    <p class="mb-2 text-[11px] font-semibold uppercase tracking-[0.16em] text-blue-800">Document preview</p>
                    <div class="overflow-hidden rounded-xl border border-blue-100 bg-white shadow-sm">
                        <div class="flex min-h-12 flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b border-slate-200 px-3 py-2 sm:px-4">
                            <div class="flex min-w-0 items-center gap-2 text-sm font-medium text-slate-800">
                                <i class="fa-regular fa-file-lines shrink-0 text-blue-700" aria-hidden="true"></i>
                                <span class="truncate" data-preview-toolbar-name></span>
                            </div>
                            <div class="flex shrink-0 items-center gap-1.5">
                                <div class="flex max-w-full items-center gap-1 overflow-x-auto" data-pdf-controls>
                                    <button type="button" data-pdf-previous aria-label="Previous page" title="Previous page" class="preview-tool-button">
                                        <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                                    </button>
                                    <span class="min-w-[3.5rem] text-center text-xs tabular-nums text-slate-700" data-pdf-page>— / —</span>
                                    <button type="button" data-pdf-next aria-label="Next page" title="Next page" class="preview-tool-button">
                                        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                                    </button>
                                    <span class="mx-1 h-5 border-l border-slate-200"></span>
                                    <button type="button" data-pdf-zoom-out aria-label="Zoom out" title="Zoom out" class="preview-tool-button">
                                        <i class="fa-solid fa-minus" aria-hidden="true"></i>
                                    </button>
                                    <span class="min-w-[3rem] text-center text-xs tabular-nums text-slate-700" data-pdf-zoom>100%</span>
                                    <button type="button" data-pdf-zoom-in aria-label="Zoom in" title="Zoom in" class="preview-tool-button">
                                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <a class="inline-flex items-center gap-2 rounded-lg bg-blue-700 px-3 py-2 text-xs font-semibold text-white transition hover:bg-blue-800"
                                   data-preview-download>
                                    <i class="fa-solid fa-download" aria-hidden="true"></i>
                                    <span class="hidden sm:inline">Download file</span>
                                    <span class="sm:hidden">Download</span>
                                </a>
                                <button type="button" data-preview-close aria-label="Close preview" title="Close preview" class="preview-tool-button">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                        <div class="min-h-[60vh] overflow-auto bg-slate-200 p-3 sm:p-6" data-preview-content></div>
                    </div>
                </section>

                <aside class="h-fit rounded-xl border border-blue-100 bg-white p-5" aria-labelledby="attachmentPreviewDetails">
                    <h3 id="attachmentPreviewDetails" class="text-[11px] font-semibold uppercase tracking-[0.16em] text-blue-800">File details</h3>
                    <dl class="mt-4 space-y-4">
                        <div>
                            <dt class="text-xs text-slate-500">File name</dt>
                            <dd class="mt-1 break-words text-sm font-semibold text-slate-900" data-preview-detail-name></dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">File type</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-900" data-preview-detail-type></dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Viewing status</dt>
                            <dd class="mt-1 inline-flex items-center gap-1.5 text-sm font-medium text-emerald-700">
                                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                <span data-preview-detail-status>Ready to preview</span>
                            </dd>
                        </div>
                    </dl>
                </aside>
            </div>
        </main>
    </section>
</div>

<style>
    .preview-tool-button {
        display: inline-flex;
        width: 2rem;
        height: 2rem;
        align-items: center;
        justify-content: center;
        border-radius: 0.375rem;
        color: #334155;
        transition: background-color 150ms ease, color 150ms ease;
    }
    .preview-tool-button:hover { background: #eff6ff; color: #1d4ed8; }
    .preview-tool-button:focus-visible { outline: 2px solid #2563eb; outline-offset: 2px; }
    .preview-tool-button:disabled { cursor: not-allowed; opacity: 0.4; }
</style>
