<!-- Hero Section -->
<section class="portal-hero text-white py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center gap-3 text-blue-100 mb-3">
            <a href="<?= BASE_URL ?>/public/portal" class="hover:text-white transition-colors">
                <i class="fa-solid fa-home"></i> Portal
            </a>
            <i class="fa-solid fa-chevron-right text-sm"></i>
            <span class="text-white font-medium">Contact Us</span>
        </div>
        
        <h1 class="text-4xl sm:text-5xl font-bold tracking-tight mb-4">
            Get in Touch
        </h1>
        <p class="text-xl text-blue-100 max-w-3xl">
            We welcome your feedback, inquiries, and legislative concerns
        </p>
        <button type="button" onclick="window.print()" class="mt-5 inline-flex items-center gap-2 rounded-lg border border-white/60 bg-white/10 px-4 py-2 text-sm font-semibold text-white hover:bg-white/20">
            <i class="fa-solid fa-print" aria-hidden="true"></i>Print contact information
        </button>
    </div>
</section>

<!-- Main Contact Information -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
            
            <!-- Contact Cards -->
            <div class="space-y-6">
                
                <div>
                    <h2 class="text-3xl font-bold text-gray-900 mb-6">Contact Information</h2>
                    <p class="text-gray-600 mb-8 leading-relaxed">
                        The Sangguniang Panlalawigan office is open to the public during regular business hours. 
                        You may visit us, call, or send a written communication to address your concerns.
                    </p>
                </div>

                <!-- Office Address -->
                <div class="bg-blue-50 rounded-xl p-6 border border-blue-200">
                    <div class="flex items-start gap-4">
                        <div class="flex-shrink-0">
                            <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-blue-900 text-white">
                                <i class="fa-solid fa-location-dot text-xl"></i>
                            </div>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 mb-2">Office Address</h3>
                            <p class="text-gray-700 leading-relaxed">
                                Sangguniang Panlalawigan Office<br>
                                Pangasinan Provincial Capitol<br>
                                Capitol Compound, Lingayen, Pangasinan<br>
                                2401 Philippines
                            </p>
                            <a href="https://www.google.com/maps/search/?api=1&amp;query=Pangasinan+Provincial+Capitol%2C+Lingayen%2C+Pangasinan"
                               target="_blank" rel="noopener noreferrer"
                               class="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-blue-800 hover:text-blue-950">
                                <i class="fa-solid fa-diamond-turn-right" aria-hidden="true"></i>Get directions
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Phone -->
                <div class="bg-slate-50 rounded-xl p-6 border border-slate-200">
                    <div class="flex items-start gap-4">
                        <div class="flex-shrink-0">
                            <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-blue-800 text-white">
                                <i class="fa-solid fa-phone text-xl"></i>
                            </div>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 mb-2">Telephone</h3>
                            <p class="text-gray-700">
                                Main Line: <strong>(075) 542-5000</strong><br>
                                <span class="text-sm text-gray-600">Available during office hours</span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Email -->
                <div class="bg-blue-50 rounded-xl p-6 border border-blue-200">
                    <div class="flex items-start gap-4">
                        <div class="flex-shrink-0">
                            <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-blue-700 text-white">
                                <i class="fa-solid fa-envelope text-xl"></i>
                            </div>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 mb-2">Email Address</h3>
                            <p class="text-gray-700">
                                <a href="mailto:info@pangasinan.gov.ph" 
                                   class="text-blue-800 hover:text-blue-950 font-medium">
                                    info@pangasinan.gov.ph
                                </a><br>
                                <span class="text-sm text-gray-600">For general inquiries and concerns</span>
                                <button type="button" id="copyContactEmail" data-email="info@pangasinan.gov.ph"
                                        class="mt-3 inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                    <i class="fa-regular fa-copy" aria-hidden="true"></i>Copy email
                                </button>
                                <span id="copyContactEmailStatus" class="mt-2 block min-h-5 text-xs text-slate-600" aria-live="polite"></span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Office Hours -->
                <div class="bg-gray-50 rounded-xl p-6 border border-gray-200">
                    <div class="flex items-start gap-4">
                        <div class="flex-shrink-0">
                            <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gray-700 text-white">
                                <i class="fa-solid fa-clock text-xl"></i>
                            </div>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 mb-2">Office Hours</h3>
                            <p class="text-gray-700">
                                <strong>Monday to Friday</strong><br>
                                8:00 AM – 12:00 PM<br>
                                1:00 PM – 5:00 PM
                            </p>
                            <p class="text-sm text-gray-600 mt-2">
                                Closed on weekends and national holidays
                            </p>
                        </div>
                    </div>
                </div>

            </div>

            <!-- How to Submit a Communication -->
            <div>
                <div class="rounded-2xl border border-blue-200 bg-blue-50 p-8 mb-8 shadow-md">
                    <h2 class="text-2xl font-bold text-gray-900 mb-4">
                        <i class="fa-solid fa-paper-plane mr-2 text-blue-700"></i>
                        Submit a Communication
                    </h2>
                    <p class="text-gray-700 leading-relaxed mb-6">
                        Members of the public may submit written communications to the Sangguniang Panlalawigan 
                        regarding matters that require legislative action or attention.
                    </p>
                </div>

                <div class="space-y-6">
                    
                    <div>
                        <h3 class="text-xl font-bold text-gray-900 mb-4">How to Submit</h3>
                    </div>

                    <div class="flex gap-4 items-start">
                        <div class="flex-shrink-0">
                            <div class="flex items-center justify-center w-10 h-10 rounded-full bg-blue-100 text-blue-900 font-bold">
                                1
                            </div>
                        </div>
                        <div>
                            <h4 class="text-lg font-semibold text-gray-900 mb-2">Prepare Your Communication</h4>
                            <p class="text-gray-700 leading-relaxed">
                                Draft a formal written communication addressed to the Sangguniang Panlalawigan. 
                                Include your full name, contact information, and a clear statement of your concern or request.
                            </p>
                        </div>
                    </div>

                    <div class="flex gap-4 items-start">
                        <div class="flex-shrink-0">
                            <div class="flex items-center justify-center w-10 h-10 rounded-full bg-blue-100 text-blue-900 font-bold">
                                2
                            </div>
                        </div>
                        <div>
                            <h4 class="text-lg font-semibold text-gray-900 mb-2">Submit in Person or by Mail</h4>
                            <p class="text-gray-700 leading-relaxed mb-3">
                                You may deliver your communication in person to the Sangguniang Panlalawigan office 
                                or send it via postal mail to our office address.
                            </p>
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                                <p class="text-sm text-gray-700 font-medium mb-1">Office of the Sangguniang Panlalawigan</p>
                                <p class="text-sm text-gray-600">
                                    Pangasinan Provincial Capitol<br>
                                    Capitol Compound, Lingayen, Pangasinan 2401
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex gap-4 items-start">
                        <div class="flex-shrink-0">
                            <div class="flex items-center justify-center w-10 h-10 rounded-full bg-blue-100 text-blue-900 font-bold">
                                3
                            </div>
                        </div>
                        <div>
                            <h4 class="text-lg font-semibold text-gray-900 mb-2">Wait for Processing</h4>
                            <p class="text-gray-700 leading-relaxed">
                                Your communication will be received, logged, and referred to the appropriate committee 
                                or office for review and action. You may be contacted if additional information is needed.
                            </p>
                        </div>
                    </div>

                    <div class="flex gap-4 items-start">
                        <div class="flex-shrink-0">
                            <div class="flex items-center justify-center w-10 h-10 rounded-full bg-blue-100 text-blue-900 font-bold">
                                4
                            </div>
                        </div>
                        <div>
                            <h4 class="text-lg font-semibold text-gray-900 mb-2">Follow Up</h4>
                            <p class="text-gray-700 leading-relaxed">
                                You may inquire about the status of your communication by contacting the office 
                                during business hours.
                            </p>
                        </div>
                    </div>

                </div>

                <div class="mt-8 bg-amber-50 rounded-xl p-6 border border-amber-200">
                    <div class="flex items-start gap-3">
                        <i class="fa-solid fa-circle-info text-amber-600 text-xl mt-1"></i>
                        <div>
                            <h4 class="text-sm font-semibold text-gray-900 mb-1">Important Note</h4>
                            <p class="text-sm text-gray-700 leading-relaxed">
                                Not all communications may result in legislative action. The Sangguniang Panlalawigan 
                                will review each submission based on its merit, relevance, and jurisdiction. 
                                Anonymous communications may not be entertained.
                            </p>
                        </div>
                    </div>
                </div>

            </div>

        </div>

    </div>
</section>

<!-- Map Section -->
<section class="py-16 bg-gray-50 border-t border-gray-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-3xl font-bold text-gray-900 mb-8 text-center">Visit Us</h2>
        
        <div class="bg-white rounded-xl shadow-md overflow-hidden border border-gray-200">
            <div id="contactMap" class="relative z-10 h-96 w-full" role="application" aria-label="Interactive map showing Pangasinan Provincial Capitol"></div>
            <div class="flex flex-col gap-3 p-6 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="font-semibold text-gray-900">Pangasinan Provincial Capitol</p>
                    <p class="text-sm text-gray-600">Capitol Road, Poblacion, Lingayen, Pangasinan 2401</p>
                    <p class="mt-1 text-xs text-gray-500">Drag to move the map; scroll, pinch, or use the controls to zoom.</p>
                </div>
                <a href="https://www.google.com/maps/search/?api=1&amp;query=16.0334652%2C120.2315805"
                   target="_blank" rel="noopener noreferrer"
                   class="inline-flex w-fit items-center gap-2 rounded-lg bg-blue-900 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                    <i class="fa-solid fa-diamond-turn-right" aria-hidden="true"></i>Open directions
                </a>
            </div>
            
            <div class="p-6 bg-white">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-center">
                    <div>
                        <div class="text-3xl font-bold text-blue-800 mb-2">
                            <i class="fa-solid fa-car"></i>
                        </div>
                        <h3 class="font-semibold text-gray-900 mb-1">By Private Vehicle</h3>
                        <p class="text-sm text-gray-600">
                            Accessible via major roads from Metro Manila and nearby provinces
                        </p>
                    </div>
                    <div>
                        <div class="text-3xl font-bold text-blue-800 mb-2">
                            <i class="fa-solid fa-bus"></i>
                        </div>
                        <h3 class="font-semibold text-gray-900 mb-1">By Public Transport</h3>
                        <p class="text-sm text-gray-600">
                            Provincial buses and jeepneys service routes to Lingayen
                        </p>
                    </div>
                    <div>
                        <div class="text-3xl font-bold text-blue-800 mb-2">
                            <i class="fa-solid fa-building"></i>
                        </div>
                        <h3 class="font-semibold text-gray-900 mb-1">At the Capitol</h3>
                        <p class="text-sm text-gray-600">
                            Located within the Capitol complex; inquire at the main entrance
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script src="<?= BASE_URL ?>/public/assets/vendor/leaflet/leaflet.js"></script>
<script>
    const contactMap = L.map('contactMap', {
        center: [16.0334652, 120.2315805],
        zoom: 16,
        dragging: true,
        touchZoom: true,
        scrollWheelZoom: true
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(contactMap);

    L.marker([16.0334652, 120.2315805])
        .addTo(contactMap)
        .bindPopup('Pangasinan Provincial Capitol');
</script>

<script>
    const copyEmailButton = document.getElementById('copyContactEmail');
    const copyEmailStatus = document.getElementById('copyContactEmailStatus');
    if (copyEmailButton && copyEmailStatus) {
        copyEmailButton.addEventListener('click', async function () {
            try {
                await navigator.clipboard.writeText(this.dataset.email);
                copyEmailStatus.textContent = 'Email address copied.';
            } catch (error) {
                copyEmailStatus.textContent = 'Copy is unavailable in this browser. Select the email address above and copy it manually.';
            }
        });
    }
</script>

<!-- FAQ Section -->
<section class="py-16 bg-white">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-3xl font-bold text-gray-900 mb-8 text-center">Frequently Asked Questions</h2>
        
        <div class="space-y-6">
            
            <div class="bg-gray-50 rounded-xl p-6 border border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900 mb-2">
                    <i class="fa-solid fa-question-circle text-blue-800 mr-2"></i>
                    What types of concerns can I bring to the Sangguniang Panlalawigan?
                </h3>
                <p class="text-gray-700 leading-relaxed">
                    You may submit concerns related to proposed legislation, requests for local ordinances, 
                    complaints about provincial services, or any matter that may require legislative action at the provincial level.
                </p>
            </div>

            <div class="bg-gray-50 rounded-xl p-6 border border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900 mb-2">
                    <i class="fa-solid fa-question-circle text-blue-800 mr-2"></i>
                    How long does it take to process a communication?
                </h3>
                <p class="text-gray-700 leading-relaxed">
                    Processing time varies depending on the nature and complexity of the matter. 
                    Routine inquiries may be addressed within a few days, while matters requiring committee deliberation 
                    may take several weeks.
                </p>
            </div>

            <div class="bg-gray-50 rounded-xl p-6 border border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900 mb-2">
                    <i class="fa-solid fa-question-circle text-blue-800 mr-2"></i>
                    Can I attend legislative sessions?
                </h3>
                <p class="text-gray-700 leading-relaxed">
                    Regular and special sessions of the Sangguniang Panlalawigan are generally open to the public, 
                    subject to available space and security protocols. Contact the office for session schedules and visitor guidelines.
                </p>
            </div>

            <div class="bg-gray-50 rounded-xl p-6 border border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900 mb-2">
                    <i class="fa-solid fa-question-circle text-blue-800 mr-2"></i>
                    How can I obtain copies of ordinances and resolutions?
                </h3>
                <p class="text-gray-700 leading-relaxed">
                    Approved and published ordinances and resolutions are available through this public portal. 
                    You may also request certified copies from the office for official purposes.
                </p>
            </div>

        </div>
    </div>
</section>

<!-- Call to Action -->
<section class="py-12 border-t border-blue-100 bg-blue-50 text-slate-800">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h2 class="text-3xl font-bold text-blue-950 mb-4">Stay Informed</h2>
        <p class="text-slate-700 mb-8 max-w-2xl mx-auto text-lg">
            Explore legislative records, learn about your representatives, and stay updated on the work 
            of the Sangguniang Panlalawigan.
        </p>
        <div class="flex flex-wrap justify-center gap-4">
            <a href="<?= BASE_URL ?>/public/portal/documents" 
               class="inline-flex items-center gap-2 px-6 py-3 bg-blue-900 text-white font-semibold rounded-xl hover:bg-blue-950 transition-colors shadow-sm">
                <i class="fa-solid fa-file-lines"></i>
                Browse Records
            </a>
            <a href="<?= BASE_URL ?>/public/portal/members" 
               class="inline-flex items-center gap-2 px-6 py-3 border border-blue-200 bg-white text-blue-900 font-semibold rounded-xl hover:bg-blue-100 transition-colors shadow-sm">
                <i class="fa-solid fa-users"></i>
                View Members
            </a>
        </div>
    </div>
</section>
