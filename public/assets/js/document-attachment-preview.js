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
    var docxControls;
    var imageControls;
    var docxPageLabel;
    var docxZoomLabel;
    var recordDetailsContainer;
    var docxPageViewer;
    var imagePreview;
    var maximizeButton;
    var maximizeIcon;
    var maximizeLabel;
    var pdfPageWrap;
    var pdfFitScale = 1;
    var pdfZoom = 1;
    var previewToken = 0;
    var previewHistoryEntry = false;
    var previewHistoryKey = '__plisAttachmentPreview';
    var legacyPreviewQueryKeys = ['_attachmentPreview', '_attachmentPreviewUrl', '_attachmentPreviewName', '_attachmentPreviewDownload'];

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
        if (document.getElementById('sidebar')) {
            modal.classList.add('app-shell-preview');
        } else if (document.querySelector('.portal-header-band')) {
            modal.classList.add('public-shell-preview');
        }
        title = modal.querySelector('#attachmentPreviewTitle');
        content = modal.querySelector('[data-preview-content]');
        downloadLink = modal.querySelector('[data-preview-download]');
        pdfPageLabel = modal.querySelector('[data-pdf-page]');
        pdfZoomLabel = modal.querySelector('[data-pdf-zoom]');
        pdfControls = modal.querySelector('[data-pdf-controls]');
        docxControls = modal.querySelector('[data-docx-controls]');
        imageControls = modal.querySelector('[data-image-controls]');
        docxPageLabel = modal.querySelector('[data-docx-page]');
        docxZoomLabel = modal.querySelector('[data-docx-zoom]');
        maximizeButton = modal.querySelector('[data-preview-maximize]');
        maximizeIcon = modal.querySelector('[data-preview-maximize-icon]');
        maximizeLabel = modal.querySelector('[data-preview-maximize-label]');
        recordDetailsContainer = modal.querySelector('[data-preview-record-details]');

        modal.querySelectorAll('[data-preview-close]').forEach(function (element) {
            element.addEventListener('click', function () {
                closeModal(false);
            });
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
            setPdfScale(pdfZoom - 0.1);
        });
        modal.querySelector('[data-pdf-zoom-in]').addEventListener('click', function () {
            setPdfScale(pdfZoom + 0.1);
        });
        modal.querySelector('[data-image-zoom-out]').addEventListener('click', function () {
            setImageZoom(imagePreview ? imagePreview.zoom - 0.1 : 1);
        });
        modal.querySelector('[data-image-zoom-in]').addEventListener('click', function () {
            setImageZoom(imagePreview ? imagePreview.zoom + 0.1 : 1);
        });
        maximizeButton.addEventListener('click', function () {
            setPreviewMaximized(!modal.classList.contains('preview-maximized'));
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                if (modal.classList.contains('preview-maximized')) {
                    setPreviewMaximized(false);
                } else {
                    closeModal();
                }
            }
        });
        window.addEventListener('resize', updateModalPdfOnResize);
    }

    function setPreviewMaximized(isMaximized) {
        modal.classList.toggle('preview-maximized', isMaximized);
        maximizeButton.setAttribute('aria-label', isMaximized ? 'Minimize preview' : 'Maximize preview');
        maximizeButton.title = isMaximized ? 'Minimize preview' : 'Maximize preview';
        maximizeIcon.setAttribute('d', isMaximized
            ? 'M8 3v5H3m13-5v5h5M3 16h5v5m8 0v-5h5'
            : 'M8 3H5a2 2 0 0 0-2 2v3m13-5h3a2 2 0 0 1 2 2v3M3 16v3a2 2 0 0 0 2 2h3m8 0h3a2 2 0 0 0 2-2v-3');
        maximizeLabel.textContent = isMaximized ? 'Minimize' : 'Maximize';
        window.dispatchEvent(new Event('resize'));
    }

    function renderRecordDetails() {
        recordDetailsContainer.replaceChildren();
        var detailPage = document.querySelector('.detail-page');
        var informationSection = detailPage
            ? Array.prototype.slice.call(detailPage.querySelectorAll('section')).find(function (section) {
                var heading = section.querySelector('h2');
                return heading && heading.textContent.trim().toLowerCase() === 'document information';
            })
            : null;
        var details = informationSection
            ? Array.prototype.slice.call(informationSection.querySelectorAll('p.text-xs.font-medium.text-gray-500')).map(function (label) {
                var value = label.nextElementSibling;
                return value
                    ? {
                        label: label.textContent.trim(),
                        value: value.textContent.trim().replace(/\s+/g, ' '),
                        badge: value.matches('span.inline-flex') ? value.cloneNode(true) : null
                    }
                    : null;
            }).filter(function (detail) {
                return detail && detail.label && detail.value;
            })
            : [];
        var detailsGrid = informationSection ? informationSection.querySelector('.grid') : null;
        if (!details.length && detailsGrid) {
            details = Array.prototype.slice.call(detailsGrid.children).map(function (cell) {
                var label = cell.querySelector('p');
                if (!label) return null;
                var value = Array.prototype.slice.call(cell.children).filter(function (child) {
                    return child !== label;
                }).map(function (child) {
                    return child.textContent.trim().replace(/\s+/g, ' ');
                }).filter(Boolean).join(' ');
                return value ? { label: label.textContent.trim(), value: value } : null;
            }).filter(Boolean);
        }

        if (!details.length) {
            var recordPanel = Array.prototype.slice.call(document.querySelectorAll('aside, section')).find(function (panel) {
                if (panel.closest('#documentAttachmentPreview')) return false;
                var heading = panel.querySelector('h2, h3');
                return heading && heading.textContent.trim().toLowerCase() === 'record details';
            });
            var recordList = recordPanel ? recordPanel.querySelector('dl') : null;
            if (recordList) {
                details = Array.prototype.slice.call(recordList.children).map(function (item) {
                    var label = item.querySelector('dt');
                    var value = item.querySelector('dd');
                    return label && value
                        ? { label: label.textContent.trim(), value: value.textContent.trim().replace(/\s+/g, ' ') }
                        : null;
                }).filter(Boolean);
            }
        }

        if (!details.length && detailPage) {
            var pageHeading = detailPage.querySelector('h1');
            var headingText = pageHeading ? pageHeading.textContent.trim() : '';
            if (headingText) details.push({ label: 'Record', value: headingText });
        }

        if (!details.length) {
            var empty = document.createElement('p');
            empty.className = 'text-sm text-slate-500';
            empty.textContent = 'Record details are not available on this page.';
            recordDetailsContainer.appendChild(empty);
            return '';
        }

        details.forEach(function (detail) {
            var item = document.createElement('div');
            var label = document.createElement('dt');
            var value = document.createElement('dd');
            label.className = 'text-xs text-slate-500';
            label.textContent = detail.label;
            value.className = 'mt-0.5 break-words text-sm text-slate-900';
            if (/^(tracking number|document number)$/i.test(detail.label)) {
                value.classList.add('font-semibold');
            }
            if (detail.badge) {
                detail.badge.classList.remove('mt-1');
                value.appendChild(detail.badge);
            } else {
                value.textContent = detail.value;
            }
            item.append(label, value);
            recordDetailsContainer.appendChild(item);
        });

        var titleDetail = details.find(function (detail) {
            return /tracking number|document number/i.test(detail.label);
        }) || details.find(function (detail) {
            return /subject matter/i.test(detail.label);
        }) || details.find(function (detail) {
            return /^record$/i.test(detail.label);
        });
        return titleDetail ? titleDetail.value : '';
    }

    function getPreviewFromHistory() {
        var state = window.history.state;
        var preview = state && typeof state === 'object' ? state[previewHistoryKey] : null;
        if (!preview || !preview.url) return null;
        return preview;
    }

    function pushPreviewHistory(previewUrl, filename, downloadUrl) {
        var state = window.history.state;
        var nextState = state && typeof state === 'object' ? Object.assign({}, state) : {};
        nextState[previewHistoryKey] = {
            url: previewUrl,
            name: filename || 'Attachment',
            downloadUrl: downloadUrl || previewUrl
        };
        if (previewHistoryEntry) {
            window.history.replaceState(nextState, '', window.location.href);
        } else {
            window.history.pushState(nextState, '', window.location.href);
        }
        previewHistoryEntry = true;
    }

    function clearLegacyPreviewQuery() {
        var url = new URL(window.location.href);
        var changed = false;
        legacyPreviewQueryKeys.forEach(function (key) {
            if (url.searchParams.has(key)) {
                url.searchParams.delete(key);
                changed = true;
            }
        });
        if (changed) {
            window.history.replaceState(window.history.state, '', url.toString());
        }
    }

    function closeModal(fromHistory) {
        if (!modal) return;
        if (!fromHistory && previewHistoryEntry) {
            previewHistoryEntry = false;
            window.history.back();
            return;
        }
        previewHistoryEntry = false;
        previewToken += 1;
        destroyPdfPreview();
        destroyDocxPageViewer();
        destroyImagePreview();
        setPreviewMaximized(false);
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        content.replaceChildren();
    }

    function openPreview(previewUrl, filename, downloadUrl, addHistory) {
        createModal();
        if (!modal) return;
        if (addHistory) pushPreviewHistory(previewUrl, filename, downloadUrl);

        var recordTitle = renderRecordDetails();
        title.textContent = recordTitle || filename || 'Attachment Preview';
        downloadLink.href = downloadUrl || previewUrl;
        downloadLink.setAttribute('download', '');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        renderPreview(previewUrl, filename);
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
        pdfPageWrap = null;
        pdfPageNumber = 1;
        pdfScale = 1;
        pdfFitScale = 1;
        pdfZoom = 1;
    }

    function destroyDocxPageViewer() {
        if (!docxPageViewer) return;
        docxPageViewer.destroy();
        docxPageViewer = null;
    }

    function destroyImagePreview() {
        if (!imagePreview) return;
        window.removeEventListener('resize', updateImagePreviewScale);
        imagePreview.image.removeEventListener('load', imagePreview.onLoad);
        imagePreview.image.removeEventListener('error', imagePreview.onError);
        imagePreview = null;
    }

    function setImageZoom(zoom) {
        if (!imagePreview) return;
        imagePreview.zoom = Math.max(0.25, Math.min(2, Math.round(zoom * 10) / 10));
        updateImagePreviewScale();
    }

    function updateImagePreviewScale() {
        if (!imagePreview || !imagePreview.image.naturalWidth || !imagePreview.image.naturalHeight) return;

        var image = imagePreview.image;
        var contentStyle = window.getComputedStyle(content);
        var paddingX = (parseFloat(contentStyle.paddingLeft) || 0)
            + (parseFloat(contentStyle.paddingRight) || 0);
        var paddingY = (parseFloat(contentStyle.paddingTop) || 0)
            + (parseFloat(contentStyle.paddingBottom) || 0);
        var availableWidth = Math.max(1, content.clientWidth - paddingX - 24);
        var availableHeight = Math.max(1, content.clientHeight - paddingY - 24);
        imagePreview.fitScale = Math.min(
            1,
            availableWidth / image.naturalWidth,
            availableHeight / image.naturalHeight
        );

        var scale = imagePreview.fitScale * imagePreview.zoom;
        var width = Math.round(image.naturalWidth * scale);
        var height = Math.round(image.naturalHeight * scale);
        var baseWidth = Math.max(1, content.clientWidth - paddingX);
        var baseHeight = Math.max(1, content.clientHeight - paddingY);
        imagePreview.wrapper.style.width = Math.max(baseWidth, width + 24) + 'px';
        imagePreview.wrapper.style.height = Math.max(baseHeight, height + 24) + 'px';
        image.style.width = width + 'px';
        image.style.height = height + 'px';

        modal.querySelector('[data-image-zoom]').textContent = Math.round(imagePreview.zoom * 100) + '%';
        modal.querySelector('[data-image-zoom-out]').disabled = imagePreview.zoom <= 0.25;
        modal.querySelector('[data-image-zoom-in]').disabled = imagePreview.zoom >= 2;
    }

    function setPdfScale(scale) {
        if (!pdfDocument) return;
        pdfZoom = Math.max(0.25, Math.min(2, Math.round(scale * 10) / 10));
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
            if (currentDocument !== pdfDocument || !pdfCanvas || !pdfPageWrap) return;
            var naturalWidth = page.getViewport({ scale: 1 }).width;
            var contentStyle = window.getComputedStyle(content);
            var contentPadding = (parseFloat(contentStyle.paddingLeft) || 0)
                + (parseFloat(contentStyle.paddingRight) || 0);
            var availableWidth = Math.max(1, content.clientWidth - contentPadding - 24);
            pdfFitScale = Math.min(1, availableWidth / naturalWidth);
            pdfScale = pdfFitScale * pdfZoom;
            var viewport = page.getViewport({ scale: pdfScale });
            var pixelRatio = window.devicePixelRatio || 1;
            var context = pdfCanvas.getContext('2d');
            pdfPageWrap.style.width = (viewport.width + 24) + 'px';
            pdfPageWrap.style.height = (viewport.height + 24) + 'px';
            pdfCanvas.width = Math.floor(viewport.width * pixelRatio);
            pdfCanvas.height = Math.floor(viewport.height * pixelRatio);
            pdfCanvas.style.width = viewport.width + 'px';
            pdfCanvas.style.height = viewport.height + 'px';
            context.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);

            pdfPageLabel.textContent = pdfPageNumber + ' / ' + currentDocument.numPages;
            pdfZoomLabel.textContent = Math.round(pdfZoom * 100) + '%';
            modal.querySelector('[data-pdf-previous]').disabled = pdfPageNumber <= 1;
            modal.querySelector('[data-pdf-next]').disabled = pdfPageNumber >= currentDocument.numPages;
            modal.querySelector('[data-pdf-zoom-out]').disabled = pdfZoom <= 0.25;
            modal.querySelector('[data-pdf-zoom-in]').disabled = pdfZoom >= 2;
            var renderTask = page.render({ canvasContext: context, viewport: viewport });
            pdfRenderTask = renderTask;
            return renderTask.promise.then(function () {
                if (currentDocument === pdfDocument && pdfRenderTask === renderTask) {
                    pdfRenderTask = null;
                    updatePreviewStatus('PDF preview');
                }
            });
        }).catch(function (error) {
            if (currentDocument === pdfDocument && error && error.name !== 'RenderingCancelledException') {
                showPreviewError(error.message || 'Unable to render this PDF.');
            }
        });
    }

    function updateModalPdfOnResize() {
        if (pdfDocument) renderPdfPage();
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
        pdfZoom = 1;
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
            pdfZoom = 1;
            content.replaceChildren();
            var pageWrap = document.createElement('div');
            pageWrap.style.display = 'flex';
            pageWrap.style.alignItems = 'center';
            pageWrap.style.justifyContent = 'center';
            pageWrap.style.boxSizing = 'border-box';
            pageWrap.style.padding = '12px';
            pageWrap.style.margin = '0 auto 16px';
            pdfCanvas = document.createElement('canvas');
            pdfCanvas.className = 'h-fit max-w-none bg-white shadow-lg';
            pdfPageWrap = pageWrap;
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
        destroyImagePreview();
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
        var scrollViewer = viewer.closest('[data-document-preview-viewer]') || viewer;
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
        var fitScale = 1;

        function updateControls() {
            pageLabel.textContent = pdf ? pageNumber + ' / ' + pdf.numPages : '— / —';
            zoomLabel.textContent = Math.round(scale * 100) + '%';
            previousButton.disabled = !pdf || pageNumber <= 1;
            nextButton.disabled = !pdf || pageNumber >= pdf.numPages;
            zoomOutButton.disabled = !pdf || scale <= 0.25;
            zoomInButton.disabled = !pdf || scale >= 2;
        }

        function setCurrentPage(nextPageNumber) {
            pageNumber = Math.max(1, Math.min(nextPageNumber, pdf.numPages));
            updateControls();
        }

        function updateCurrentPage() {
            if (!pages.length) return;
            if (!pageObserver) renderVisiblePages();
            var viewerCenter = scrollViewer.getBoundingClientRect().top + scrollViewer.clientHeight / 2;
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
                - scrollViewer.getBoundingClientRect().top
                + scrollViewer.scrollTop;
            scrollViewer.scrollTo({ top: top, behavior: 'smooth' });
            renderPage(pageEntry);
        }

        function changeZoom(nextScale) {
            if (!pdf) return;
            scale = Math.max(0.25, Math.min(2, Math.round(nextScale * 10) / 10));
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
            var naturalWidth = pageObjects[0].getViewport({ scale: 1 }).width;
            var availableWidth = Math.max(160, scrollViewer.clientWidth - (window.innerWidth < 640 ? 24 : 48));
            fitScale = Math.max(0.25, Math.min(1, availableWidth / naturalWidth));
            scale = fitScale;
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
            scrollViewer.addEventListener('scroll', updateCurrentPage, { passive: true });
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

    function initializeStandaloneDocxViewer(viewer) {
        viewer = viewer || document.querySelector('[data-standalone-docx-viewer]');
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
        var zoom = 1;
        var pageLayouts = [];
        var widestPageWidth = 0;
        var fitScale = 1;
        var isActive = true;

        function handlePreviousPage() {
            navigateToPage(pageNumber - 1);
        }

        function handleNextPage() {
            navigateToPage(pageNumber + 1);
        }

        function handleZoomOut() {
            changeZoom(zoom - 0.1);
        }

        function handleZoomIn() {
            changeZoom(zoom + 0.1);
        }

        function handleScroll() {
            if (isActive) updateCurrentPage();
        }

        function handleResize() {
            if (!isActive || !pages.length) return;
            var currentPageNumber = pageNumber;
            applyResponsiveLayout();
            navigateToPage(currentPageNumber);
            window.requestAnimationFrame(updateCurrentPage);
        }

        function updateControls() {
            pageLabel.textContent = pages.length ? pageNumber + ' / ' + pages.length : '— / —';
            zoomLabel.textContent = Math.round(zoom * 100) + '%';
            previousButton.disabled = !pages.length || pageNumber <= 1;
            nextButton.disabled = !pages.length || pageNumber >= pages.length;
            zoomOutButton.disabled = !pages.length || zoom <= 0.25;
            zoomInButton.disabled = !pages.length || zoom >= 2;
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
            var maxTop = Math.max(0, scrollViewer.scrollHeight - scrollViewer.clientHeight);
            top = Math.min(Math.max(0, top - 12), maxTop);
            scrollViewer.scrollTop = top;
        }

        function changeZoom(nextZoom) {
            if (!pages.length) return;
            zoom = Math.max(0.25, Math.min(2, Math.round(nextZoom * 10) / 10));
            applyResponsiveLayout();
        }

        function initializePageControls() {
            var wrapper = preview.querySelector('.docx-wrapper');
            var renderedSections = wrapper
                ? Array.prototype.slice.call(wrapper.children).filter(function (element) {
                    return element.matches('section.docx');
                })
                : [];
            if (!renderedSections.length) {
                throw new Error('No pages were rendered for this DOCX file.');
            }
            pageLayouts = renderedSections.map(function (renderedSection) {
                var renderedStyle = window.getComputedStyle(renderedSection);
                var naturalWidth = parseCssPixels(renderedStyle.width, renderedSection.getBoundingClientRect().width);
                var naturalHeight = parseCssPixels(renderedStyle.minHeight, 0)
                    || parseCssPixels(renderedStyle.height, renderedSection.getBoundingClientRect().height);
                var paddingTop = parseCssPixels(renderedStyle.paddingTop, 0);
                var paddingRight = parseCssPixels(renderedStyle.paddingRight, 0);
                var paddingBottom = parseCssPixels(renderedStyle.paddingBottom, 0);
                var paddingLeft = parseCssPixels(renderedStyle.paddingLeft, 0);
                var contentWidth = Math.max(1, naturalWidth - paddingLeft - paddingRight);
                preparePageContent(renderedSection, contentWidth);

                return {
                    template: renderedSection.cloneNode(true),
                    naturalWidth: naturalWidth,
                    naturalHeight: naturalHeight,
                    paddingTop: paddingTop,
                    paddingBottom: paddingBottom,
                    paddingLeft: paddingLeft,
                    contentWidth: contentWidth,
                    usableHeight: Math.max(1, naturalHeight - paddingTop - paddingBottom),
                    contentHeight: renderedSection.querySelector('article').scrollHeight
                };
            });
            widestPageWidth = pageLayouts.reduce(function (widest, layout) {
                return Math.max(widest, layout.naturalWidth);
            }, 1);
            applyResponsiveLayout();

            previousButton.addEventListener('click', handlePreviousPage);
            nextButton.addEventListener('click', handleNextPage);
            zoomOutButton.addEventListener('click', handleZoomOut);
            zoomInButton.addEventListener('click', handleZoomIn);
            scrollViewer.addEventListener('scroll', handleScroll, { passive: true });
            window.addEventListener('resize', handleResize);
            updateControls();
            updateCurrentPage();
        }

        function parseCssPixels(value, fallback) {
            var parsed = parseFloat(value);
            return isNaN(parsed) ? fallback : parsed;
        }

        function preparePageContent(section, contentWidth) {
            var article = section.querySelector('article');
            if (!article) {
                throw new Error('The rendered DOCX page has no content area.');
            }
            article.style.width = contentWidth + 'px';
            article.style.maxWidth = contentWidth + 'px';
            article.style.margin = '0';

            Array.prototype.slice.call(article.children).forEach(function (element) {
                if (element.tagName !== 'TABLE') return;

                element.style.setProperty('width', contentWidth + 'px', 'important');
                element.style.setProperty('max-width', contentWidth + 'px', 'important');
                element.style.setProperty('min-width', '0', 'important');
                element.style.setProperty('float', 'none', 'important');
                element.style.setProperty('margin', '0', 'important');
                element.style.setProperty('box-sizing', 'border-box', 'important');
                element.style.tableLayout = 'fixed';

                var columns = Array.prototype.slice.call(element.querySelectorAll('col'));
                var columnWidths = columns.map(function (column) {
                    return column.getBoundingClientRect().width || contentWidth / Math.max(1, columns.length);
                });
                var totalColumnWidth = columnWidths.reduce(function (total, width) {
                    return total + width;
                }, 0) || contentWidth;
                columns.forEach(function (column, index) {
                    var width = contentWidth * columnWidths[index] / totalColumnWidth;
                    column.style.setProperty('width', width + 'px', 'important');
                });

                var rows = Array.prototype.slice.call(element.rows);
                rows.forEach(function (row) {
                    var columnIndex = 0;
                    Array.prototype.slice.call(row.cells).forEach(function (cell) {
                        var span = Math.max(1, cell.colSpan || 1);
                        var cellWidth = columnWidths.slice(columnIndex, columnIndex + span)
                            .reduce(function (total, width) { return total + width; }, 0);
                        cell.style.setProperty('width', (contentWidth * cellWidth / totalColumnWidth) + 'px', 'important');
                        columnIndex += span;
                    });
                });
            });
        }

        function createPage(layout, pageIndex, scaleValue) {
            var section = layout.template.cloneNode(true);
            var article = section.querySelector('article');
            if (!article) {
                throw new Error('The rendered DOCX page has no content area.');
            }
            if (pageIndex > 0) article.setAttribute('aria-hidden', 'true');
            section.style.width = (layout.naturalWidth * scaleValue) + 'px';
            section.style.height = (layout.naturalHeight * scaleValue) + 'px';
            section.style.minWidth = '0';
            section.style.minHeight = '0';
            section.style.padding = '0';
            section.style.margin = '0 0 ' + (12 * scaleValue) + 'px';
            section.style.overflow = 'hidden';
            section.style.position = 'relative';
            section.style.flex = 'none';

            var contentViewport = document.createElement('div');
            contentViewport.style.position = 'absolute';
            contentViewport.style.left = (layout.paddingLeft * scaleValue) + 'px';
            contentViewport.style.top = (layout.paddingTop * scaleValue) + 'px';
            contentViewport.style.width = (layout.contentWidth * scaleValue + 1) + 'px';
            contentViewport.style.height = (layout.usableHeight * scaleValue) + 'px';
            contentViewport.style.overflow = 'hidden';

            article.style.position = 'absolute';
            article.style.left = '0';
            article.style.top = (-pageIndex * layout.usableHeight * scaleValue) + 'px';
            article.style.width = layout.contentWidth + 'px';
            article.style.maxWidth = layout.contentWidth + 'px';
            article.style.margin = '0';
            article.style.transform = 'scale(' + scaleValue + ')';
            article.style.transformOrigin = 'top left';
            section.appendChild(contentViewport);
            contentViewport.appendChild(article);
            return section;
        }

        function applyResponsiveLayout() {
            if (!pageLayouts.length) return;

            var gutter = 24;
            var availableWidth = Math.max(1, preview.clientWidth - gutter);
            fitScale = Math.min(1, availableWidth / widestPageWidth);
            scale = Math.max(0.05, Math.min(2, fitScale * zoom));
            var wrapper = preview.querySelector('.docx-wrapper');
            if (!wrapper) return;

            wrapper.replaceChildren();
            pages = [];
            pageLayouts.forEach(function (layout) {
                var pageCount = Math.max(1, Math.ceil(layout.contentHeight / layout.usableHeight));
                for (var pageIndex = 0; pageIndex < pageCount; pageIndex += 1) {
                    var page = createPage(layout, pageIndex, scale);
                    wrapper.appendChild(page);
                    pages.push(page);
                }
            });

            wrapper.style.width = (widestPageWidth * scale + 24) + 'px';
            wrapper.style.padding = '12px';
            pageNumber = Math.min(pageNumber, pages.length);
            updateControls();
        }

        loadDocxPreviewLibraries().then(function () {
            if (!isActive) return null;
            return fetch(fileUrl, { credentials: 'same-origin' });
        }).then(function (response) {
            if (!response || !isActive) return null;
            if (!response.ok) {
                throw new Error('Attachment preview failed (HTTP ' + response.status + ').');
            }
            return response.arrayBuffer();
        }).then(function (buffer) {
            if (!buffer || !isActive) return null;
            if (!window.docx || typeof window.docx.renderAsync !== 'function') {
                throw new Error('The document preview library did not load.');
            }
            return window.docx.renderAsync(buffer, preview, null, {
                ignoreLastRenderedPageBreak: false
            });
        }).then(function () {
            if (!isActive) return;
            initializePageControls();
            status.remove();
            if (viewer.closest('#documentAttachmentPreview')) {
                updatePreviewStatus('Document preview');
            }
        }).catch(function (error) {
            if (!isActive) return;
            preview.replaceChildren();
            status.className = 'mb-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700';
            status.textContent = error.message || 'Unable to preview this document.';
            if (viewer.closest('#documentAttachmentPreview')) {
                updatePreviewStatus('Preview unavailable');
            }
        });

        return {
            destroy: function () {
                if (!isActive) return;
                isActive = false;
                previousButton.removeEventListener('click', handlePreviousPage);
                nextButton.removeEventListener('click', handleNextPage);
                zoomOutButton.removeEventListener('click', handleZoomOut);
                zoomInButton.removeEventListener('click', handleZoomIn);
                scrollViewer.removeEventListener('scroll', handleScroll);
                window.removeEventListener('resize', handleResize);
                preview.replaceChildren();
            }
        };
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
        destroyDocxPageViewer();
        destroyImagePreview();
        setPreviewMaximized(false);
        content.replaceChildren();
        pdfControls.classList.toggle('hidden', extension !== 'pdf');
        docxControls.classList.toggle('hidden', extension !== 'docx');
        imageControls.classList.toggle('hidden', ['png', 'jpg', 'jpeg', 'gif', 'webp'].indexOf(extension) === -1);
        modal.querySelector('[data-preview-toolbar-name]').textContent = filename || 'Attachment';
        modal.querySelector('[data-preview-detail-name]').textContent = filename || 'Attachment';
        modal.querySelector('[data-preview-detail-type]').textContent = extension ? extension.toUpperCase() : 'Unknown';
        modal.querySelector('[data-preview-file-type]').textContent = extension ? extension.toUpperCase() : 'FILE';
        updatePreviewStatus('Preparing preview…');
        pdfPageLabel.textContent = '— / —';
        pdfZoomLabel.textContent = '100%';
        docxPageLabel.textContent = '— / —';
        docxZoomLabel.textContent = '100%';

        if (extension === 'pdf') {
            loadPdfPreview(url, token);
            return;
        }

        if (['png', 'jpg', 'jpeg', 'gif', 'webp'].indexOf(extension) !== -1) {
            updatePreviewStatus('Loading image…');
            loadImagePreview(url, filename);
            return;
        }

        if (extension === 'docx') {
            var viewer = document.createElement('div');
            viewer.className = 'w-full';
            viewer.setAttribute('data-standalone-docx-viewer', '');
            viewer.setAttribute('data-document-url', url);
            var status = document.createElement('p');
            status.className = 'mb-3 text-center text-sm text-slate-600';
            status.setAttribute('role', 'status');
            status.setAttribute('data-standalone-docx-status', '');
            status.textContent = 'Preparing document preview…';
            var preview = document.createElement('div');
            preview.className = 'mx-auto max-w-full';
            preview.setAttribute('data-standalone-docx-content', '');
            preview.setAttribute('data-preview-docx', '');
            viewer.append(status, preview);
            content.appendChild(viewer);
            updatePreviewStatus('Loading DOCX…');
            docxPageViewer = initializeStandaloneDocxViewer(viewer);
            return;
        }

        showDownloadFallback('Preview is not available for this file type. Use Download to open it in a compatible application.');
    }

    function loadImagePreview(url, filename) {
        var imageWrap = document.createElement('div');
        imageWrap.className = 'attachment-preview-image-wrap';
        imageWrap.setAttribute('data-preview-image-wrap', '');
        var image = document.createElement('img');
        image.className = 'attachment-preview-image';
        image.alt = filename || 'Document preview';
        image.draggable = false;
        var onLoad = function () {
            if (!imagePreview || imagePreview.image !== image) return;
            updateImagePreviewScale();
            updatePreviewStatus('Image preview');
        };
        var onError = function () {
            if (!imagePreview || imagePreview.image !== image) return;
            showPreviewError('Unable to load this image.');
        };
        imagePreview = {
            image: image,
            wrapper: imageWrap,
            zoom: 1,
            onLoad: onLoad,
            onError: onError
        };
        image.addEventListener('load', onLoad);
        image.addEventListener('error', onError);
        window.addEventListener('resize', updateImagePreviewScale);
        imageWrap.appendChild(image);
        content.appendChild(imageWrap);
        image.src = url;
        if (image.complete && image.naturalWidth > 0) onLoad();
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
        var previewUrl = link.getAttribute('data-preview-url') || link.href;
        var filename = link.getAttribute('data-preview-name')
            || link.getAttribute('download')
            || decodeURIComponent((link.href.split('?')[0].split('#')[0].split('/').pop() || '').replace(/\+/g, ' '));
        openPreview(previewUrl, filename, link.getAttribute('data-download-url') || link.href, true);
    });

    window.addEventListener('popstate', function () {
        clearLegacyPreviewQuery();
        var preview = getPreviewFromHistory();
        if (preview) {
            previewHistoryEntry = true;
            openPreview(preview.url, preview.name, preview.downloadUrl, false);
        } else if (modal && !modal.classList.contains('hidden')) {
            closeModal(true);
        }
    });

    clearLegacyPreviewQuery();
    var initialPreview = getPreviewFromHistory();
    if (initialPreview) {
        openPreview(initialPreview.url, initialPreview.name, initialPreview.downloadUrl, false);
        previewHistoryEntry = true;
    }

    window.documentAttachmentPreviewBase = previewBaseUrl;
}());
