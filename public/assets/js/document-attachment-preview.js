(function () {
    'use strict';

    var attachmentExtensions = [
        'pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'docx',
        'doc', 'xls', 'xlsx', 'ppt', 'pptx', 'csv', 'zip', 'rar'
    ];
    var modal;
    var title;
    var content;
    var downloadLink;
    var scriptPromises = Object.create(null);
    var docxPreviewPromise;
    var pdfPreviewPromise;
    var currentScript = document.currentScript;
    var previewBaseUrl = currentScript
        ? currentScript.getAttribute('data-base-url') || ''
        : '';
    if (!previewBaseUrl && currentScript) {
        var viewerScriptPath = currentScript.getAttribute('src') || '';
        var viewerAssetMarker = '/public/assets/js/document-attachment-preview.js';
        var viewerAssetIndex = viewerScriptPath.indexOf(viewerAssetMarker);
        if (viewerAssetIndex >= 0) {
            previewBaseUrl = viewerScriptPath.substring(0, viewerAssetIndex);
        }
    }
    var pdfLoadingTask;
    var pdfDocument;
    var pdfRenderTask;
    var pdfPageNumber = 1;
    var pdfScale = 1;
    var pdfCanvas;
    var pdfPageLabel;
    var pdfZoomLabel;
    var pdfControls;
    var previewToken = 0;

    function getExtension(url) {
        var path = url.split('?')[0].split('#')[0];
        var filename = path.substring(path.lastIndexOf('/') + 1);
        var dot = filename.lastIndexOf('.');
        return dot >= 0 ? filename.substring(dot + 1).toLowerCase() : '';
    }

    function createModal() {
        if (modal) return;

        modal = document.getElementById('documentAttachmentPreview');
        if (!modal) return;
        title = modal.querySelector('#attachmentPreviewTitle');
        content = modal.querySelector('[data-preview-content]');
        downloadLink = modal.querySelector('[data-preview-download]');
        pdfPageLabel = modal.querySelector('[data-pdf-page]');
        pdfZoomLabel = modal.querySelector('[data-pdf-zoom]');
        pdfControls = modal.querySelector('[data-pdf-controls]');

        modal.querySelectorAll('[data-preview-close]').forEach(function (element) {
            element.addEventListener('click', closeModal);
        });
        modal.querySelector('[data-pdf-previous]').addEventListener('click', function () {
            if (pdfDocument && pdfPageNumber > 1) {
                pdfPageNumber -= 1;
                renderPdfPage();
            }
        });
        modal.querySelector('[data-pdf-next]').addEventListener('click', function () {
            if (pdfDocument && pdfPageNumber < pdfDocument.numPages) {
                pdfPageNumber += 1;
                renderPdfPage();
            }
        });
        modal.querySelector('[data-pdf-zoom-out]').addEventListener('click', function () {
            setPdfScale(pdfScale - 0.1);
        });
        modal.querySelector('[data-pdf-zoom-in]').addEventListener('click', function () {
            setPdfScale(pdfScale + 0.1);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeModal();
            }
        });
    }

    function closeModal() {
        if (!modal) return;
        previewToken += 1;
        destroyPdfPreview();
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        content.replaceChildren();
    }

    function destroyPdfPreview() {
        if (pdfRenderTask) {
            pdfRenderTask.cancel();
            pdfRenderTask = null;
        }
        pdfDocument = null;
        if (pdfLoadingTask) {
            pdfLoadingTask.destroy().catch(function () {});
            pdfLoadingTask = null;
        }
        pdfCanvas = null;
        pdfPageNumber = 1;
        pdfScale = 1;
    }

    function setPdfScale(scale) {
        if (!pdfDocument) return;
        pdfScale = Math.max(0.5, Math.min(2, Math.round(scale * 10) / 10));
        renderPdfPage();
    }

    function renderPdfPage() {
        if (!pdfDocument || !pdfCanvas) return;
        if (pdfRenderTask) {
            pdfRenderTask.cancel();
            pdfRenderTask = null;
        }

        var currentDocument = pdfDocument;
        currentDocument.getPage(pdfPageNumber).then(function (page) {
            if (currentDocument !== pdfDocument || !pdfCanvas) return;
            var viewport = page.getViewport({ scale: pdfScale });
            var pixelRatio = window.devicePixelRatio || 1;
            var context = pdfCanvas.getContext('2d');
            pdfCanvas.width = Math.floor(viewport.width * pixelRatio);
            pdfCanvas.height = Math.floor(viewport.height * pixelRatio);
            pdfCanvas.style.width = viewport.width + 'px';
            pdfCanvas.style.height = viewport.height + 'px';
            context.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);

            pdfPageLabel.textContent = pdfPageNumber + ' / ' + currentDocument.numPages;
            pdfZoomLabel.textContent = Math.round(pdfScale * 100) + '%';
            modal.querySelector('[data-pdf-previous]').disabled = pdfPageNumber <= 1;
            modal.querySelector('[data-pdf-next]').disabled = pdfPageNumber >= currentDocument.numPages;
            modal.querySelector('[data-pdf-zoom-out]').disabled = pdfScale <= 0.5;
            modal.querySelector('[data-pdf-zoom-in]').disabled = pdfScale >= 2;
            var renderTask = page.render({ canvasContext: context, viewport: viewport });
            pdfRenderTask = renderTask;
            return renderTask.promise.then(function () {
                if (currentDocument === pdfDocument && pdfRenderTask === renderTask) {
                    pdfRenderTask = null;
                    updatePreviewStatus('PDF preview');
                }
            });
        }).catch(function (error) {
            if (error && error.name !== 'RenderingCancelledException') {
                showPreviewError(error.message || 'Unable to render this PDF.');
            }
        });
    }

    function loadPdfPreview(url, token) {
        var baseUrl = previewBaseUrl || window.documentAttachmentPreviewBase || '';
        if (!pdfPreviewPromise) {
            pdfPreviewPromise = import(baseUrl + '/public/assets/vendor/pdfjs/pdf.min.js').then(function (pdfjs) {
                pdfjs.GlobalWorkerOptions.workerSrc = baseUrl + '/public/assets/vendor/pdfjs/pdf.worker.min.js';
                return pdfjs;
            }).catch(function (error) {
                pdfPreviewPromise = null;
                throw error;
            });
        }

        showPreviewStatus('Loading PDF…');
        pdfPreviewPromise.then(function (pdfjs) {
            if (token !== previewToken) return null;
            pdfLoadingTask = pdfjs.getDocument({ url: url, withCredentials: true });
            return pdfLoadingTask.promise;
        }).then(function (documentProxy) {
            if (!documentProxy) return;
            if (token !== previewToken) {
                documentProxy.destroy();
                return;
            }
            pdfDocument = documentProxy;
            pdfPageNumber = 1;
            pdfScale = 1;
            content.replaceChildren();
            var pageWrap = document.createElement('div');
            pageWrap.className = 'flex min-h-[60vh] min-w-full justify-center';
            pdfCanvas = document.createElement('canvas');
            pdfCanvas.className = 'h-fit max-w-none bg-white shadow-lg';
            pageWrap.appendChild(pdfCanvas);
            content.appendChild(pageWrap);
            renderPdfPage();
        }).catch(function (error) {
            if (token === previewToken) {
                showPreviewError(error.message || 'Unable to load this PDF.');
            }
        });
    }

    function showPreviewStatus(message) {
        content.replaceChildren();
        var status = document.createElement('div');
        status.className = 'flex min-h-[60vh] items-center justify-center gap-3 text-sm text-slate-600';
        status.setAttribute('role', 'status');
        status.innerHTML = '<span class="h-5 w-5 animate-spin rounded-full border-2 border-blue-200 border-t-blue-700"></span>';
        var label = document.createElement('span');
        label.textContent = message;
        status.appendChild(label);
        content.appendChild(status);
        updatePreviewStatus(message);
    }

    function showPreviewError(message) {
        content.replaceChildren();
        var status = document.createElement('div');
        status.className = 'flex min-h-[45vh] flex-col items-center justify-center gap-2 rounded-lg bg-red-50 px-4 text-center text-sm text-red-700';
        status.setAttribute('role', 'alert');
        status.textContent = message;
        content.appendChild(status);
        updatePreviewStatus('Preview unavailable');
    }

    function updatePreviewStatus(message) {
        var status = modal.querySelector('[data-preview-detail-status]');
        if (status) status.textContent = message;
    }

    function initializeStandalonePdfViewer() {
        var viewer = document.querySelector('[data-pdf-document-viewer]');
        if (!viewer) return;

        var fileUrl = viewer.getAttribute('data-pdf-url');
        var status = viewer.querySelector('[data-standalone-pdf-status]');
        var pagesContainer = viewer.querySelector('[data-standalone-pdf-pages]');
        var controlRoot = viewer.closest('[aria-label="Document preview"]') || viewer;
        var pageLabel = controlRoot.querySelector('[data-standalone-pdf-page]');
        var zoomLabel = controlRoot.querySelector('[data-standalone-pdf-zoom]');
        var previousButton = controlRoot.querySelector('[data-standalone-pdf-previous]');
        var nextButton = controlRoot.querySelector('[data-standalone-pdf-next]');
        var zoomOutButton = controlRoot.querySelector('[data-standalone-pdf-zoom-out]');
        var zoomInButton = controlRoot.querySelector('[data-standalone-pdf-zoom-in]');
        if (!pageLabel || !zoomLabel || !previousButton || !nextButton || !zoomOutButton || !zoomInButton) {
            return;
        }

        var pdf;
        var pages = [];
        var pageObserver = null;
        var pageNumber = 1;
        var scale = 1;

        function updateControls() {
            pageLabel.textContent = pdf ? pageNumber + ' / ' + pdf.numPages : '— / —';
            zoomLabel.textContent = Math.round(scale * 100) + '%';
            previousButton.disabled = !pdf || pageNumber <= 1;
            nextButton.disabled = !pdf || pageNumber >= pdf.numPages;
            zoomOutButton.disabled = !pdf || scale <= 0.5;
            zoomInButton.disabled = !pdf || scale >= 2;
        }

        function setCurrentPage(nextPageNumber) {
            pageNumber = Math.max(1, Math.min(nextPageNumber, pdf.numPages));
            updateControls();
        }

        function updateCurrentPage() {
            if (!pages.length) return;
            if (!pageObserver) renderVisiblePages();
            var viewerCenter = viewer.getBoundingClientRect().top + viewer.clientHeight / 2;
            var closestPage = pageNumber;
            var closestDistance = Infinity;

            pages.forEach(function (pageEntry) {
                var bounds = pageEntry.element.getBoundingClientRect();
                var distance = Math.abs(bounds.top + bounds.height / 2 - viewerCenter);
                if (distance < closestDistance) {
                    closestDistance = distance;
                    closestPage = pageEntry.number;
                }
            });

            setCurrentPage(closestPage);
        }

        function updatePageDimensions(pageEntry) {
            var viewport = pageEntry.page.getViewport({ scale: scale });
            var pixelRatio = window.devicePixelRatio || 1;
            pageEntry.element.style.width = viewport.width + 'px';
            pageEntry.element.style.height = viewport.height + 'px';
            pageEntry.canvas.width = Math.floor(viewport.width * pixelRatio);
            pageEntry.canvas.height = Math.floor(viewport.height * pixelRatio);
            pageEntry.canvas.style.width = viewport.width + 'px';
            pageEntry.canvas.style.height = viewport.height + 'px';
            return { viewport: viewport, pixelRatio: pixelRatio };
        }

        function renderPage(pageEntry) {
            if (!pageEntry.page || pageEntry.renderedScale === scale || pageEntry.renderTask) return;
            var dimensions = updatePageDimensions(pageEntry);
            var context = pageEntry.canvas.getContext('2d');
            context.setTransform(dimensions.pixelRatio, 0, 0, dimensions.pixelRatio, 0, 0);
            var renderScale = scale;
            var task = pageEntry.page.render({
                canvasContext: context,
                viewport: dimensions.viewport
            });
            pageEntry.renderTask = task;
            task.promise.then(function () {
                if (pageEntry.renderTask === task) {
                    pageEntry.renderTask = null;
                    pageEntry.renderedScale = renderScale;
                    status.textContent = 'PDF preview';
                }
            }).catch(function (error) {
                if (pageEntry.renderTask === task) {
                    pageEntry.renderTask = null;
                }
                if (error && error.name !== 'RenderingCancelledException') {
                    status.textContent = error.message || 'Unable to display this PDF.';
                    status.className = 'rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700';
                }
            });
        }

        function renderVisiblePages() {
            var bounds = viewer.getBoundingClientRect();
            pages.forEach(function (pageEntry) {
                var pageBounds = pageEntry.element.getBoundingClientRect();
                if (pageBounds.bottom >= bounds.top - 250 && pageBounds.top <= bounds.bottom + 250) {
                    renderPage(pageEntry);
                }
            });
        }

        function navigateToPage(nextPageNumber) {
            if (!pdf || !pages.length) return;
            var pageEntry = pages[Math.max(1, Math.min(nextPageNumber, pdf.numPages)) - 1];
            setCurrentPage(pageEntry.number);
            var top = pageEntry.element.getBoundingClientRect().top
                - viewer.getBoundingClientRect().top
                + viewer.scrollTop;
            viewer.scrollTo({ top: top, behavior: 'smooth' });
            renderPage(pageEntry);
        }

        function changeZoom(nextScale) {
            if (!pdf) return;
            scale = Math.max(0.5, Math.min(2, Math.round(nextScale * 10) / 10));
            pages.forEach(function (pageEntry) {
                if (pageEntry.renderTask) {
                    pageEntry.renderTask.cancel();
                    pageEntry.renderTask = null;
                }
                pageEntry.renderedScale = 0;
                updatePageDimensions(pageEntry);
            });
            updateControls();
            renderVisiblePages();
        }

        function createPageView(pageObjects) {
            pages = pageObjects.map(function (page, index) {
                var pageElement = document.createElement('div');
                pageElement.className = 'flex justify-center bg-white shadow-lg';
                pageElement.setAttribute('aria-label', 'PDF page ' + (index + 1));
                pageElement.setAttribute('data-pdf-page', index + 1);
                var canvas = document.createElement('canvas');
                canvas.className = 'block max-w-none';
                pageElement.appendChild(canvas);
                pagesContainer.appendChild(pageElement);

                var pageEntry = {
                    number: index + 1,
                    page: page,
                    element: pageElement,
                    canvas: canvas,
                    renderTask: null,
                    renderedScale: 0
                };
                updatePageDimensions(pageEntry);
                return pageEntry;
            });

            if ('IntersectionObserver' in window) {
                pageObserver = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting) {
                            var observedPageNumber = Number(entry.target.getAttribute('data-pdf-page'));
                            var pageEntry = pages[observedPageNumber - 1];
                            if (pageEntry) renderPage(pageEntry);
                        }
                    });
                }, { root: viewer, rootMargin: '250px 0px' });
                pages.forEach(function (pageEntry) {
                    pageObserver.observe(pageEntry.element);
                });
            }

            updateControls();
            viewer.addEventListener('scroll', updateCurrentPage, { passive: true });
            renderVisiblePages();
            updateCurrentPage();
            status.textContent = 'PDF preview';
        }

        previousButton.addEventListener('click', function () {
            if (pdf && pageNumber > 1) navigateToPage(pageNumber - 1);
        });
        nextButton.addEventListener('click', function () {
            if (pdf && pageNumber < pdf.numPages) navigateToPage(pageNumber + 1);
        });
        zoomOutButton.addEventListener('click', function () {
            changeZoom(scale - 0.1);
        });
        zoomInButton.addEventListener('click', function () {
            changeZoom(scale + 0.1);
        });
        updateControls();
        if (!fileUrl) return;
        if (!status || !pagesContainer) return;

        status.textContent = 'Loading PDF…';
        var baseUrl = previewBaseUrl || window.documentAttachmentPreviewBase || '';
        import(baseUrl + '/public/assets/vendor/pdfjs/pdf.min.js').then(function (pdfjs) {
            pdfjs.GlobalWorkerOptions.workerSrc = baseUrl + '/public/assets/vendor/pdfjs/pdf.worker.min.js';
            return pdfjs.getDocument({ url: fileUrl, withCredentials: true }).promise;
        }).then(function (documentProxy) {
            pdf = documentProxy;
            if (pdf.numPages < 1) {
                throw new Error('This PDF does not contain any pages.');
            }
            var pageRequests = [];
            for (var index = 1; index <= pdf.numPages; index += 1) {
                pageRequests.push(pdf.getPage(index));
            }
            return Promise.all(pageRequests);
        }).then(function (pageObjects) {
            createPageView(pageObjects);
        }).catch(function (error) {
            status.textContent = error.message || 'Unable to load this PDF.';
            status.className = 'rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700';
        });
    }

    function initializeStandaloneDocxViewer() {
        var viewer = document.querySelector('[data-standalone-docx-viewer]');
        if (!viewer) return;

        var fileUrl = viewer.getAttribute('data-document-url');
        var status = viewer.querySelector('[data-standalone-docx-status]');
        var preview = viewer.querySelector('[data-standalone-docx-content]');
        if (!fileUrl || !status || !preview) return;

        var controlRoot = viewer.closest('[aria-label="Document preview"]') || viewer;
        var scrollViewer = viewer.closest('[data-document-preview-viewer]') || viewer;
        var pageLabel = controlRoot.querySelector('[data-standalone-docx-page]');
        var zoomLabel = controlRoot.querySelector('[data-standalone-docx-zoom]');
        var previousButton = controlRoot.querySelector('[data-standalone-docx-previous]');
        var nextButton = controlRoot.querySelector('[data-standalone-docx-next]');
        var zoomOutButton = controlRoot.querySelector('[data-standalone-docx-zoom-out]');
        var zoomInButton = controlRoot.querySelector('[data-standalone-docx-zoom-in]');
        if (!pageLabel || !zoomLabel || !previousButton || !nextButton || !zoomOutButton || !zoomInButton) {
            status.className = 'mb-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700';
            status.textContent = 'Document page controls could not be initialized.';
            return;
        }

        var pages = [];
        var pageNumber = 1;
        var scale = 1;

        function updateControls() {
            pageLabel.textContent = pages.length ? pageNumber + ' / ' + pages.length : '— / —';
            zoomLabel.textContent = Math.round(scale * 100) + '%';
            previousButton.disabled = !pages.length || pageNumber <= 1;
            nextButton.disabled = !pages.length || pageNumber >= pages.length;
            zoomOutButton.disabled = !pages.length || scale <= 0.5;
            zoomInButton.disabled = !pages.length || scale >= 2;
        }

        function setCurrentPage(nextPageNumber) {
            pageNumber = Math.max(1, Math.min(nextPageNumber, pages.length));
            updateControls();
        }

        function updateCurrentPage() {
            if (!pages.length) return;
            var viewerCenter = scrollViewer.getBoundingClientRect().top + scrollViewer.clientHeight / 2;
            var closestPageNumber = pageNumber;
            var closestDistance = Infinity;

            pages.forEach(function (page, index) {
                var bounds = page.getBoundingClientRect();
                var distance = Math.abs(bounds.top + bounds.height / 2 - viewerCenter);
                if (distance < closestDistance) {
                    closestDistance = distance;
                    closestPageNumber = index + 1;
                }
            });

            setCurrentPage(closestPageNumber);
        }

        function navigateToPage(nextPageNumber) {
            if (!pages.length) return;
            var page = pages[Math.max(1, Math.min(nextPageNumber, pages.length)) - 1];
            setCurrentPage(pages.indexOf(page) + 1);
            var top = page.getBoundingClientRect().top
                - scrollViewer.getBoundingClientRect().top
                + scrollViewer.scrollTop;
            scrollViewer.scrollTo({ top: top, behavior: 'smooth' });
        }

        function changeZoom(nextScale) {
            if (!pages.length) return;
            scale = Math.max(0.5, Math.min(2, Math.round(nextScale * 10) / 10));
            var wrapper = preview.querySelector('.docx-wrapper');
            if (wrapper) wrapper.style.zoom = String(scale);
            updateControls();
            window.requestAnimationFrame(updateCurrentPage);
        }

        function initializePageControls() {
            pages = Array.prototype.slice.call(preview.querySelectorAll('.docx-wrapper > section.docx'));
            if (!pages.length) {
                throw new Error('No pages were rendered for this DOCX file.');
            }

            previousButton.addEventListener('click', function () {
                navigateToPage(pageNumber - 1);
            });
            nextButton.addEventListener('click', function () {
                navigateToPage(pageNumber + 1);
            });
            zoomOutButton.addEventListener('click', function () {
                changeZoom(scale - 0.1);
            });
            zoomInButton.addEventListener('click', function () {
                changeZoom(scale + 0.1);
            });
            scrollViewer.addEventListener('scroll', updateCurrentPage, { passive: true });
            updateControls();
            updateCurrentPage();
        }

        loadDocxPreviewLibraries().then(function () {
            return fetch(fileUrl, { credentials: 'same-origin' });
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('Attachment preview failed (HTTP ' + response.status + ').');
            }
            return response.arrayBuffer();
        }).then(function (buffer) {
            if (!window.docx || typeof window.docx.renderAsync !== 'function') {
                throw new Error('The document preview library did not load.');
            }
            return window.docx.renderAsync(buffer, preview, null, {
                ignoreLastRenderedPageBreak: false
            });
        }).then(function () {
            initializePageControls();
            status.remove();
        }).catch(function (error) {
            preview.replaceChildren();
            status.className = 'mb-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700';
            status.textContent = error.message || 'Unable to preview this document.';
        });
    }

    function initializeStandaloneImageViewer() {
        var image = document.querySelector('[data-standalone-document-image]');
        var status = document.querySelector('[data-standalone-image-status]');
        if (!image || !status) return;

        image.addEventListener('load', function () {
            status.remove();
        }, { once: true });
        image.addEventListener('error', function () {
            status.className = 'rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700';
            status.textContent = 'Unable to load this image.';
        }, { once: true });
        if (image.complete && image.naturalWidth > 0) {
            status.remove();
        }
    }

    function initializeStandaloneDocumentFullscreen() {
        var button = document.querySelector('[data-standalone-document-fullscreen]');
        if (!button) return;

        var previewCard = button.closest('[data-document-preview-card]');
        if (!previewCard) return;

        function updateFullscreenButton() {
            var isFullscreen = document.fullscreenElement === previewCard;
            var icon = button.querySelector('i');
            button.setAttribute('aria-label', isFullscreen ? 'Exit fullscreen' : 'Enter fullscreen');
            button.title = isFullscreen ? 'Exit fullscreen' : 'Enter fullscreen';
            if (icon) {
                icon.classList.toggle('fa-expand', !isFullscreen);
                icon.classList.toggle('fa-compress', isFullscreen);
            }
        }

        button.addEventListener('click', function () {
            if (document.fullscreenElement === previewCard && document.exitFullscreen) {
                document.exitFullscreen().catch(function () {
                    button.title = 'Unable to exit fullscreen.';
                });
                return;
            }
            if (!previewCard.requestFullscreen) {
                button.title = 'Fullscreen is not supported by this browser.';
                return;
            }
            previewCard.requestFullscreen().catch(function () {
                button.title = 'Unable to enter fullscreen.';
            });
        });
        document.addEventListener('fullscreenchange', updateFullscreenButton);
        updateFullscreenButton();
    }

    function showDownloadFallback(message) {
        content.innerHTML = '';
        var wrapper = document.createElement('div');
        wrapper.className = 'flex min-h-[45vh] flex-col items-center justify-center gap-3 text-center text-slate-600';
        var description = document.createElement('p');
        description.className = 'text-sm text-gray-700';
        description.textContent = message;
        wrapper.appendChild(description);
        content.appendChild(wrapper);
        updatePreviewStatus('Preview unavailable');
    }

    function renderPreview(url, filename) {
        var extension = getExtension(filename || url);
        var token = ++previewToken;
        destroyPdfPreview();
        content.replaceChildren();
        pdfControls.classList.toggle('hidden', extension !== 'pdf');
        modal.querySelector('[data-preview-toolbar-name]').textContent = filename || 'Attachment';
        modal.querySelector('[data-preview-detail-name]').textContent = filename || 'Attachment';
        modal.querySelector('[data-preview-detail-type]').textContent = extension ? extension.toUpperCase() : 'Unknown';
        modal.querySelector('[data-preview-file-type]').textContent = extension ? extension.toUpperCase() : 'FILE';
        updatePreviewStatus('Preparing preview…');
        pdfPageLabel.textContent = '— / —';
        pdfZoomLabel.textContent = '100%';

        if (extension === 'pdf') {
            loadPdfPreview(url, token);
            return;
        }

        if (['png', 'jpg', 'jpeg', 'gif', 'webp'].indexOf(extension) !== -1) {
            updatePreviewStatus('Image preview');
            var imageWrap = document.createElement('div');
            imageWrap.className = 'flex min-h-[60vh] items-center justify-center';
            var image = document.createElement('img');
            image.src = url;
            image.alt = filename;
            image.className = 'max-h-[75vh] max-w-full object-contain shadow-lg';
            image.addEventListener('error', function () {
                showPreviewError('Unable to load this image.');
            }, { once: true });
            imageWrap.appendChild(image);
            content.appendChild(imageWrap);
            return;
        }

        if (extension === 'docx') {
            var status = document.createElement('p');
            status.className = 'text-sm text-gray-600';
            status.textContent = 'Preparing document preview…';
            var preview = document.createElement('div');
            preview.className = 'min-h-[60vh] overflow-auto bg-white p-6 shadow-lg';
            content.append(status, preview);
            updatePreviewStatus('Loading DOCX…');

            loadDocxPreviewLibraries().then(function () {
                return fetch(url, { credentials: 'same-origin' });
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('Attachment preview failed (HTTP ' + response.status + ').');
                }
                return response.arrayBuffer();
            }).then(function (buffer) {
                if (!window.docx || typeof window.docx.renderAsync !== 'function') {
                    throw new Error('The document preview library did not load.');
                }
                if (!window.JSZip || typeof window.JSZip.loadAsync !== 'function') {
                    throw new Error('The ZIP preview library did not initialize correctly.');
                }
                return window.docx.renderAsync(buffer, preview);
            }).then(function () {
                status.remove();
                updatePreviewStatus('Document preview');
            }).catch(function (error) {
                status.className = 'rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700';
                status.textContent = error.message || 'Unable to preview this document.';
                updatePreviewStatus('Preview unavailable');
            });
            return;
        }

        showDownloadFallback('Preview is not available for this file type. Use Download to open it in a compatible application.');
    }

    function loadDocxPreviewLibraries() {
        if (docxPreviewPromise) return docxPreviewPromise;

        var baseUrl = previewBaseUrl || window.documentAttachmentPreviewBase || '';
        docxPreviewPromise = loadScript(
            baseUrl + '/public/assets/js/jszip.min.js',
            function () {
                return window.JSZip && typeof window.JSZip.loadAsync === 'function';
            }
        ).then(function () {
            return loadScript(
                baseUrl + '/public/assets/js/docx-preview.min.js',
                function () {
                    return window.docx && typeof window.docx.renderAsync === 'function';
                }
            );
        }).catch(function (error) {
            docxPreviewPromise = null;
            throw error;
        });

        return docxPreviewPromise;
    }

    function loadScript(src, isReady) {
        if (isReady()) return Promise.resolve();
        if (scriptPromises[src]) return scriptPromises[src];

        var existing = document.querySelector('script[src="' + src + '"]');
        if (existing && existing.dataset.loaded === 'true') {
            return Promise.reject(
                new Error('Preview library loaded without its required API: ' + src)
            );
        }

        scriptPromises[src] = new Promise(function (resolve, reject) {
            var script = existing || document.createElement('script');

            function cleanup() {
                script.removeEventListener('load', onLoad);
                script.removeEventListener('error', onError);
            }

            function onLoad() {
                script.dataset.loaded = 'true';
                cleanup();
                if (isReady()) {
                    resolve();
                    return;
                }
                delete scriptPromises[src];
                script.remove();
                reject(new Error('Preview library loaded without its required API: ' + src));
            }

            function onError() {
                cleanup();
                delete scriptPromises[src];
                script.remove();
                reject(new Error('Could not load preview library (check for HTTP 404): ' + src));
            }

            script.addEventListener('load', onLoad, { once: true });
            script.addEventListener('error', onError, { once: true });

            if (!existing) {
                script.src = src;
                document.head.appendChild(script);
            }
        });

        return scriptPromises[src];
    }

    function isAttachmentLink(link) {
        if (link.hasAttribute('data-attachment-preview')) return true;
        var url = link.href || '';
        return link.target === '_blank'
            && attachmentExtensions.indexOf(getExtension(url)) !== -1;
    }

    function labelAsPreview(link) {
        Array.from(link.childNodes).forEach(function (node) {
            if (node.nodeType === Node.TEXT_NODE && node.textContent.trim()) {
                node.textContent = node.textContent.replace(/^\s*(Download|View)\s*$/i, 'Preview');
            }
        });
        if (!link.hasAttribute('aria-label') && !link.textContent.trim()) {
            link.setAttribute('aria-label', 'Preview attachment');
        }
        if (/^(Download|View)$/i.test((link.getAttribute('title') || '').trim())) {
            link.setAttribute('title', 'Preview attachment');
        }
    }

    document.querySelectorAll('a[href]').forEach(function (link) {
        if (isAttachmentLink(link)) labelAsPreview(link);
    });

    initializeStandalonePdfViewer();
    initializeStandaloneDocxViewer();
    initializeStandaloneImageViewer();
    initializeStandaloneDocumentFullscreen();

    document.addEventListener('click', function (event) {
        var target = event.target instanceof Element ? event.target : event.target.parentElement;
        var link = target ? target.closest('a[href]') : null;
        if (!link || !isAttachmentLink(link)) return;

        event.preventDefault();
        createModal();
        if (!modal) return;

        var previewUrl = link.getAttribute('data-preview-url') || link.href;
        var filename = link.getAttribute('data-preview-name')
            || link.getAttribute('download')
            || decodeURIComponent((link.href.split('?')[0].split('#')[0].split('/').pop() || '').replace(/\+/g, ' '));

        title.textContent = filename || 'Attachment Preview';
        downloadLink.href = link.getAttribute('data-download-url') || link.href;
        downloadLink.setAttribute('download', '');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        renderPreview(previewUrl, filename);
    });

    window.documentAttachmentPreviewBase = previewBaseUrl;
}());
