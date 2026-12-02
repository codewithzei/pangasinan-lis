<div id="documentAttachmentPreview"
     class="fixed inset-0 z-[120] hidden items-center justify-center bg-white p-0"
     role="dialog"
     aria-modal="true"
     aria-labelledby="attachmentPreviewTitle">
    <div class="absolute inset-0 bg-white"
         data-preview-close></div>
    <section class="relative z-10 flex h-full w-full flex-col overflow-hidden bg-white text-slate-900">
        <main class="min-h-0 flex-1 overflow-y-auto bg-slate-50" data-preview-main>
            <div class="mx-auto grid min-h-full w-full max-w-none grid-cols-1 gap-6 px-5 py-6 sm:px-8 lg:grid-cols-[minmax(0,1fr)_19rem]" data-preview-layout>
                <header class="relative col-span-full overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md" data-preview-shell-header>
                    <div class="relative z-10 flex min-h-28 items-center justify-between gap-4 px-4 py-4 sm:px-7 sm:py-5">
                        <div class="flex min-w-0 items-center gap-3 sm:gap-4">
                            <button type="button" data-preview-close
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                                    aria-label="Back to document" title="Back to document">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                                </svg>
                            </button>
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-100" data-preview-document-number>DOCUMENT PREVIEW</p>
                                <h2 id="attachmentPreviewTitle" class="mt-1 break-words text-xl font-bold leading-tight text-white sm:text-2xl"></h2>
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    <span class="rounded-full border border-white/20 bg-white/10 px-2.5 py-1 text-[11px] font-semibold text-white" data-preview-file-type>FILE</span>
                                    <span class="inline-flex items-center gap-1 rounded-full border border-white/20 bg-white/10 px-2.5 py-1 text-[11px] font-medium text-white">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        Attachment preview
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="hidden shrink-0 items-center gap-3 pr-2 sm:flex">
                            <img src="<?= BASE_URL ?>/public/assets/images/branding/logo.png"
                                 alt=""
                                 class="h-12 w-12 object-contain">
                            <div class="hidden text-right text-white/90 lg:block">
                                <p class="text-xs font-semibold">Pangasinan Legis+</p>
                                <p class="mt-0.5 text-[10px] text-blue-100">Legislative Information System</p>
                            </div>
                        </div>
                    </div>
                    <div class="pointer-events-none absolute -right-10 -top-20 h-56 w-56 rounded-full bg-white/10"></div>
                    <div class="pointer-events-none absolute -bottom-28 right-32 h-64 w-64 rounded-full bg-white/5"></div>
                </header>

                <section class="min-w-0" aria-label="Document preview">
                    <p class="mb-2 text-[11px] font-semibold uppercase tracking-[0.16em] text-blue-800" data-preview-section-title>Document preview</p>
                    <div class="overflow-hidden rounded-xl border border-blue-100 bg-white shadow-md shadow-blue-950/5" data-preview-card>
                        <div class="flex flex-col gap-3 border-b border-slate-200 bg-white px-3 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-4" data-preview-toolbar>
                            <div class="flex min-w-0 items-center gap-2 text-sm font-medium text-slate-800">
                                <svg class="h-4 w-4 shrink-0 text-blue-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2zm7 0v5h5m-9 4h6m-6 4h6"/>
                                </svg>
                                <span class="truncate" data-preview-toolbar-name></span>
                            </div>
                            <div class="flex min-w-0 flex-wrap items-center gap-1 sm:justify-end">
                                <div class="flex items-center gap-1 overflow-x-auto" data-pdf-controls>
                                    <button type="button" data-pdf-previous aria-label="Previous page" title="Previous page" class="preview-tool-button">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 18l-6-6 6-6"/>
                                        </svg>
                                    </button>
                                    <span class="min-w-[3.5rem] text-center text-xs tabular-nums text-slate-700" data-pdf-page>— / —</span>
                                    <button type="button" data-pdf-next aria-label="Next page" title="Next page" class="preview-tool-button">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 18l6-6-6-6"/>
                                        </svg>
                                    </button>
                                    <span class="mx-1 h-5 border-l border-slate-200"></span>
                                    <button type="button" data-pdf-zoom-out aria-label="Zoom out" title="Zoom out" class="preview-tool-button">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14"/>
                                        </svg>
                                    </button>
                                    <span class="min-w-[3rem] text-center text-xs tabular-nums text-slate-700" data-pdf-zoom>100%</span>
                                    <button type="button" data-pdf-zoom-in aria-label="Zoom in" title="Zoom in" class="preview-tool-button">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m-7-7h14"/>
                                        </svg>
                                    </button>
                                </div>
                                <div class="hidden flex items-center gap-1 overflow-x-auto" data-docx-controls>
                                    <button type="button" data-docx-previous data-standalone-docx-previous aria-label="Previous page" title="Previous page" class="preview-tool-button" disabled>
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 18l-6-6 6-6"/>
                                        </svg>
                                    </button>
                                    <span class="min-w-[3.5rem] text-center text-xs tabular-nums text-slate-700" data-docx-page data-standalone-docx-page>— / —</span>
                                    <button type="button" data-docx-next data-standalone-docx-next aria-label="Next page" title="Next page" class="preview-tool-button" disabled>
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 18l6-6-6-6"/>
                                        </svg>
                                    </button>
                                    <span class="mx-1 h-5 border-l border-slate-200"></span>
                                    <button type="button" data-docx-zoom-out data-standalone-docx-zoom-out aria-label="Zoom out" title="Zoom out" class="preview-tool-button" disabled>
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14"/>
                                        </svg>
                                    </button>
                                    <span class="min-w-[3rem] text-center text-xs tabular-nums text-slate-700" data-docx-zoom data-standalone-docx-zoom>100%</span>
                                    <button type="button" data-docx-zoom-in data-standalone-docx-zoom-in aria-label="Zoom in" title="Zoom in" class="preview-tool-button" disabled>
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m-7-7h14"/>
                                        </svg>
                                    </button>
                                </div>
                                <div class="hidden flex items-center gap-1 overflow-x-auto" data-image-controls>
                                    <button type="button" data-image-zoom-out aria-label="Zoom out" title="Zoom out" class="preview-tool-button" disabled>
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14"/>
                                        </svg>
                                    </button>
                                    <span class="min-w-[3rem] text-center text-xs font-semibold tabular-nums text-slate-700" data-image-zoom>100%</span>
                                    <button type="button" data-image-zoom-in aria-label="Zoom in" title="Zoom in" class="preview-tool-button" disabled>
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m-7-7h14"/>
                                        </svg>
                                    </button>
                                </div>
                                <span class="mx-1 h-5 border-l border-slate-200"></span>
                                <button type="button" data-preview-maximize aria-label="Maximize preview" title="Maximize preview" class="preview-tool-button">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" data-preview-maximize-icon
                                              d="M8 3H5a2 2 0 0 0-2 2v3m13-5h3a2 2 0 0 1 2 2v3M3 16v3a2 2 0 0 0 2 2h3m8 0h3a2 2 0 0 0 2-2v-3"/>
                                    </svg>
                                    <span class="sr-only" data-preview-maximize-label>Maximize</span>
                                </button>
                            </div>
                        </div>
                        <div class="min-h-[60vh] max-h-[75vh] overflow-auto bg-slate-200 p-3 sm:p-6" data-preview-content data-document-preview-viewer></div>
                    </div>
                </section>

                <aside class="h-fit rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="attachmentPreviewDetails" data-preview-details>
                    <h3 id="attachmentPreviewDetails" class="text-[11px] font-semibold uppercase tracking-[0.16em] text-blue-800">Record details</h3>
                    <dl class="mt-4 space-y-3.5" data-preview-record-details></dl>

                    <section class="mt-5 rounded-xl border border-blue-100 bg-blue-50/60 p-4">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-blue-900">Attachment</h4>
                        <dl class="mt-3 space-y-3">
                            <div>
                                <dt class="text-xs text-slate-500">File name</dt>
                                <dd class="mt-1 break-words text-sm font-semibold text-slate-900" data-preview-detail-name></dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <dt class="text-xs text-slate-500">File type</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-900" data-preview-detail-type></dd>
                                </div>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-1 text-xs font-medium text-emerald-700 shadow-sm">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                    <span data-preview-detail-status>Ready to preview</span>
                                </span>
                            </div>
                        </dl>
                        <a class="mt-4 flex w-full items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800"
                           data-preview-download>
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v12m0 0l4-4m-4 4l-4-4M5 19h14"/>
                            </svg>
                            Download file
                        </a>
                    </section>
                </aside>
            </div>
        </main>
    </section>
</div>

<style>
    #documentAttachmentPreview.app-shell-preview {
        top: 5rem;
        left: 0;
    }

    @media (min-width: 1024px) {
        #documentAttachmentPreview.app-shell-preview {
            left: 18rem;
        }
    }

    #documentAttachmentPreview.public-shell-preview {
        top: 9.125rem;
    }

    @media (max-width: 767px) {
        #documentAttachmentPreview.public-shell-preview {
            top: 6.75rem;
        }
    }

    .preview-tool-button {
        display: inline-flex;
        width: 2rem;
        height: 2rem;
        align-items: center;
        justify-content: center;
        border-radius: 0.5rem;
        color: #334155;
        transition: background-color 150ms ease, color 150ms ease;
    }
    .preview-tool-button:hover { background: #eff6ff; color: #1d4ed8; }
    .preview-tool-button:focus-visible { outline: 2px solid #2563eb; outline-offset: 2px; }
    .preview-tool-button:disabled { cursor: not-allowed; opacity: 0.4; }

    @media (max-width: 640px) {
        .preview-tool-button {
            width: 1.875rem;
            height: 1.875rem;
        }
    }

    .attachment-preview-image-wrap {
        display: flex;
        align-items: center;
        justify-content: center;
        box-sizing: border-box;
        margin: 0 auto;
        padding: 12px;
    }

    .attachment-preview-image {
        display: block;
        max-width: none;
        max-height: none;
        object-fit: contain;
        background: white;
        box-shadow: 0 12px 28px rgb(15 23 42 / 18%);
    }

    #documentAttachmentPreview.preview-maximized [data-preview-shell-header],
    #documentAttachmentPreview.preview-maximized [data-preview-details],
    #documentAttachmentPreview.preview-maximized [data-preview-section-title] {
        display: none;
    }

    #documentAttachmentPreview.preview-maximized [data-preview-main] {
        overflow: hidden;
        background: #0f172a;
    }

    #documentAttachmentPreview.preview-maximized [data-preview-layout] {
        display: flex;
        width: 100%;
        max-width: none;
        height: 100%;
        min-height: 0;
        gap: 0;
        padding: 0;
    }

    #documentAttachmentPreview.preview-maximized [aria-label="Document preview"] {
        display: flex;
        width: 100%;
        min-height: 0;
        flex: 1;
        flex-direction: column;
        padding: 0;
    }

    #documentAttachmentPreview.preview-maximized [data-preview-card] {
        display: flex;
        min-height: 0;
        flex: 1;
        flex-direction: column;
        border: 0;
        border-radius: 0;
        background: #0f172a;
        box-shadow: none;
    }

    #documentAttachmentPreview.preview-maximized [data-preview-toolbar] {
        flex: none;
        border-color: #334155;
    }

    #documentAttachmentPreview.preview-maximized [data-preview-content] {
        min-height: 0;
        max-height: none;
        flex: 1;
    }

    [data-preview-docx] {
        width: 100%;
    }

    [data-preview-docx] .docx-wrapper {
        margin: 0 auto;
        box-sizing: border-box;
    }

    [data-preview-docx] .docx-wrapper > section.docx {
        margin: 0 auto 1rem !important;
        box-sizing: border-box !important;
        overflow: hidden !important;
        flex: none !important;
    }

    [data-preview-docx] .docx-wrapper table,
    [data-preview-docx] .docx-wrapper img {
        max-width: 100% !important;
    }

    [data-preview-docx] .docx-wrapper table {
        table-layout: fixed;
        min-width: 0 !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
        float: none !important;
        box-sizing: border-box !important;
    }

    [data-preview-docx] .docx-wrapper section.docx > article {
        margin: 0;
    }
</style>
