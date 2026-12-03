<?php
$pageTitle = $pageTitle ?? 'Public Portal';
$currentRoute = $GLOBALS['route'] ?? '';
$currentCategory = $_GET['category'] ?? '';
$navLinkClass = static function (string $target) use ($currentRoute, $currentCategory): string {
    $current = match ($target) {
        'home' => $currentRoute === 'public/portal',
        'about' => $currentRoute === 'public/portal/about',
        'members' => in_array($currentRoute, ['public/portal/members', 'public/portal/members/profile'], true),
        'documents' => in_array($currentRoute, ['public/portal/documents', 'public/portal/documents/view'], true),
        'contact' => $currentRoute === 'public/portal/contact',
        default => false,
    };
    return $current
        ? 'border-yellow-300 text-white'
        : 'border-transparent text-blue-100 hover:border-blue-200 hover:text-white';
};
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> | <?= APP_NAME ?></title>

    <link rel="icon" type="image/png" sizes="32x32" href="<?= BASE_URL ?>/public/assets/images/branding/favicon-32x32.png">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= BASE_URL ?>/public/assets/images/branding/apple-touch-icon.png">

    <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/output.css?v=<?= filemtime(__DIR__ . '/../../../public/assets/css/output.css') ?>">
    <?php if ($currentRoute === 'public/portal/contact'): ?>
        <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/vendor/leaflet/leaflet.css">
    <?php endif; ?>
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* Shared public portal styles */
        .hero-gradient {
            background: linear-gradient(120deg, #163b68 0%, #1d5b96 100%);
        }

        .portal-hero {
            background-color: #163b68;
            background-position: center, center 56%;
            background-repeat: no-repeat;
            background-size: cover;
        }

        .portal-brand-name {
            color: oklch(0.28 0.03 256 / 1);
        }

        .portal-header-band {
            background-color: #fff;
        }

        .mobile-menu-icon {
            display: flex;
            width: 1.25rem;
            height: 1.25rem;
            flex-direction: column;
            justify-content: space-between;
        }

        .mobile-menu-icon span {
            display: block;
            height: 2px;
            border-radius: 9999px;
            background: currentColor;
            transition: transform 200ms ease, opacity 200ms ease;
        }

        #mobileMenuBtn[aria-expanded="true"] .mobile-menu-icon span:first-child {
            transform: translateY(9px) rotate(45deg);
        }

        #mobileMenuBtn[aria-expanded="true"] .mobile-menu-icon span:nth-child(2) {
            opacity: 0;
        }

        #mobileMenuBtn[aria-expanded="true"] .mobile-menu-icon span:last-child {
            transform: translateY(-9px) rotate(-45deg);
        }

        .mobile-menu {
            display: grid;
            grid-template-rows: 0fr;
            border-bottom: 1px solid transparent;
            opacity: 0;
            transform: translateY(-0.5rem);
            visibility: hidden;
            pointer-events: none;
            transition: grid-template-rows 300ms ease, border-color 200ms ease, opacity 200ms ease, transform 300ms ease, visibility 0s linear 300ms;
        }

        .mobile-menu.is-open {
            grid-template-rows: 1fr;
            border-color: #e2e8f0;
            opacity: 1;
            transform: translateY(0);
            visibility: visible;
            pointer-events: auto;
            transition-delay: 0s;
        }

        .mobile-menu-inner {
            min-height: 0;
            overflow: hidden;
        }

        @media (min-width: 768px) {
            .mobile-menu {
                display: none;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .mobile-menu-icon span,
            .mobile-menu {
                transition: none;
            }
        }

        .portal-cta-primary {
            background: #fff;
            color: #163b68;
        }

        .portal-cta-primary:hover {
            background: #eff6ff;
        }

        .portal-cta-outline {
            background: rgb(15 49 84 / 0.18);
            border-color: rgb(255 255 255 / 0.65);
            color: #fff;
        }

        .portal-cta-outline:hover {
            background: rgb(255 255 255 / 0.12);
        }
        
        .card-hover {
            transition: all 0.3s ease;
        }
        
        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        }
        
        .official-seal {
            background-color: #163b68;
            display: flex;
            align-items: center;
        }

        .portal-hero,
        .official-seal {
            background-image:
                linear-gradient(120deg, rgba(10, 35, 75, 0.60) 0%, rgba(14, 58, 105, 0.45) 58%, rgba(18, 67, 115, 0.30) 100%),
                url('<?= BASE_URL ?>/public/assets/images/branding/Provincial_Capitol_of_Pangasinan.jpg');
        }

        a:focus-visible,
        button:focus-visible,
        input:focus-visible,
        select:focus-visible,
        textarea:focus-visible {
            outline: 3px solid #fbbf24;
            outline-offset: 3px;
        }

        /* Consistent public page title typography */
        main h1 {
            max-width: 48rem;
            margin-bottom: 1.25rem;
            font-family: ui-serif, Georgia, Cambria, "Times New Roman", Times, serif;
            font-size: 1.875rem;
            font-weight: 700;
            line-height: 1.25;
            letter-spacing: -0.025em;
        }

        @media (min-width: 640px) {
            main h1 {
                font-size: 2.25rem;
            }
        }

        @media (min-width: 1024px) {
            main h1 {
                font-size: 3rem;
            }
        }

        /* Consistent Pangasinan Capitol and branding image sizing */
        .portal-hero,
        .official-seal {
            min-height: 25rem;
            background-position: center, center 56%;
            background-repeat: no-repeat;
            background-size: cover, cover;
        }

        .pangasinan-brand-image {
            width: 3.5rem;
            height: 3.5rem;
            object-fit: contain;
        }

    </style>
</head>

<body class="font-inter bg-gray-50 text-gray-800">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-lg focus:bg-white focus:px-4 focus:py-3 focus:text-gray-900 focus:shadow-lg">
        Skip to main content
    </a>

    <!-- Public Navigation Header -->
    <header class="sticky top-0 z-50 shadow-sm">
        <div class="bg-blue-950 text-blue-100">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-1.5 text-[10px] sm:px-6 sm:text-xs lg:px-8">
                <span class="truncate">An official public information portal of the Province of Pangasinan</span>
                <span class="hidden shrink-0 sm:inline">Public records · Read-only access</span>
            </div>
        </div>

        <div class="portal-header-band">
            <div class="mx-auto flex min-h-20 max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <a href="<?= BASE_URL ?>/public/portal" class="flex min-w-0 items-center gap-3 hover:opacity-80 transition-opacity">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden sm:h-14 sm:w-14">
                        <img src="<?= BASE_URL ?>/public/assets/images/branding/logo.png" alt="<?= APP_NAME ?> Logo" class="pangasinan-brand-image" />
                    </span>
                    <span class="min-w-0">
                        <span class="portal-brand-name block font-serif text-sm font-bold leading-tight sm:text-lg">Pangasinan Legislative Information System</span>
                        <span class="mt-1 block text-[10px] leading-tight text-slate-600 sm:text-xs">Sangguniang Panlalawigan of Pangasinan</span>
                    </span>
                </a>

                <form method="GET" action="<?= BASE_URL ?>/public/portal/search" class="relative hidden w-full max-w-xs md:block">
                    <label class="sr-only" for="publicRecordSearch">Search all public information</label>
                    <input id="publicRecordSearch" type="search" name="q" aria-label="Search all public information" placeholder="Search all public information" class="w-full rounded-lg border border-slate-200 bg-slate-50 py-2 pl-10 pr-4 text-sm text-slate-800 placeholder:text-slate-400 focus:border-blue-700 focus:ring-2 focus:ring-blue-700" />
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                </form>

                <button id="mobileMenuBtn" class="inline-flex shrink-0 items-center justify-center rounded-lg p-2 text-blue-950 hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-700 md:hidden" aria-expanded="false" aria-controls="mobileMenu" aria-label="Open navigation menu">
                    <span class="mobile-menu-icon" aria-hidden="true">
                        <span></span>
                        <span></span>
                        <span></span>
                    </span>
                </button>
            </div>
        </div>

        <div class="bg-blue-900">
            <nav class="mx-auto hidden max-w-7xl items-center justify-between overflow-x-auto px-4 md:flex sm:px-6 lg:px-8" aria-label="Main">
                <a href="<?= BASE_URL ?>/public/portal" aria-current="<?= $currentRoute === 'public/portal' ? 'page' : 'false' ?>" class="whitespace-nowrap border-b-2 px-1 py-2.5 text-[11px] font-semibold transition-colors lg:px-3 lg:text-xs <?= $navLinkClass('home') ?> hover:bg-blue-800">Home</a>
                <a href="<?= BASE_URL ?>/public/portal/about" aria-current="<?= $currentRoute === 'public/portal/about' ? 'page' : 'false' ?>" class="whitespace-nowrap border-b-2 px-1 py-2.5 text-[11px] font-semibold transition-colors hover:bg-blue-800 lg:px-3 lg:text-xs <?= $navLinkClass('about') ?>">About PLIS</a>
                <a href="<?= BASE_URL ?>/public/portal/members" aria-current="<?= in_array($currentRoute, ['public/portal/members', 'public/portal/members/profile'], true) ? 'page' : 'false' ?>" class="whitespace-nowrap border-b-2 px-1 py-2.5 text-[11px] font-semibold transition-colors hover:bg-blue-800 lg:px-3 lg:text-xs <?= $navLinkClass('members') ?>">SP Members</a>
                <a href="<?= BASE_URL ?>/public/portal/documents" aria-current="<?= $currentRoute === 'public/portal/documents' && $currentCategory === '' ? 'page' : 'false' ?>" class="whitespace-nowrap border-b-2 px-1 py-2.5 text-[11px] font-semibold transition-colors hover:bg-blue-800 lg:px-3 lg:text-xs <?= $navLinkClass('documents') ?>">Legislative Documents</a>
                <a href="<?= BASE_URL ?>/public/portal/contact" aria-current="<?= $currentRoute === 'public/portal/contact' ? 'page' : 'false' ?>" class="whitespace-nowrap border-b-2 px-1 py-2.5 text-[11px] font-semibold transition-colors hover:bg-blue-800 lg:px-3 lg:text-xs <?= $navLinkClass('contact') ?>">Contact Us</a>
            </nav>
        </div>

        <div id="mobileMenu" class="mobile-menu bg-white md:hidden" aria-hidden="true" inert>
            <div class="mobile-menu-inner">
                <nav class="mx-auto max-w-7xl space-y-1 px-4 py-3 sm:px-6" aria-label="Mobile navigation">
                    <a href="<?= BASE_URL ?>/public/portal" class="block rounded-lg px-4 py-3 text-sm font-medium text-blue-950 hover:bg-blue-50">Home</a>
                    <a href="<?= BASE_URL ?>/public/portal/about" class="block rounded-lg px-4 py-3 text-sm font-medium text-blue-950 hover:bg-blue-50">About PLIS</a>
                    <a href="<?= BASE_URL ?>/public/portal/members" class="block rounded-lg px-4 py-3 text-sm font-medium text-blue-950 hover:bg-blue-50">SP Members</a>
                    <a href="<?= BASE_URL ?>/public/portal/documents" class="block rounded-lg px-4 py-3 text-sm font-medium text-blue-950 hover:bg-blue-50">Legislative Documents</a>
                    <a href="<?= BASE_URL ?>/public/portal/contact" class="block rounded-lg px-4 py-3 text-sm font-medium text-blue-950 hover:bg-blue-50">Contact Us</a>
                </nav>
                <form method="GET" action="<?= BASE_URL ?>/public/portal/search" class="mx-auto max-w-7xl px-4 pb-4 sm:px-6">
                    <label class="sr-only" for="mobilePublicRecordSearch">Search all public information</label>
                    <input id="mobilePublicRecordSearch" type="search" name="q" placeholder="Search all public information" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-blue-700 focus:ring-2 focus:ring-blue-700" />
                </form>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main id="main-content" class="min-h-screen">
        <?= $content ?? '' ?>
    </main>

    <!-- Public Footer -->
    <footer class="bg-gray-900 text-gray-300 <?= $currentRoute === 'public/portal/contact' ? 'mt-0' : 'mt-16' ?>">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-12 lg:px-8">
            <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <div class="mb-4 flex items-center gap-3">
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-white/10">
                            <img
                                src="<?= BASE_URL ?>/public/assets/images/branding/logo.png"
                                alt="<?= APP_NAME ?> Logo"
                                class="pangasinan-brand-image p-1"
                            />
                        </div>
                        <div>
                            <p class="text-sm font-bold text-white">Pangasinan Legislative Information System</p>
                            <p class="text-xs text-gray-400">Sangguniang Panlalawigan of Pangasinan</p>
                        </div>
                    </div>
                    <p class="text-sm leading-relaxed text-gray-300">
                        Public access to approved ordinances, resolutions, and session records of the Sangguniang Panlalawigan.
                    </p>
                </div>

                <div>
                    <h3 class="mb-4 text-sm font-semibold uppercase tracking-wider text-white">Quick links</h3>
                    <ul class="space-y-2 text-sm text-gray-400">
                        <li><a href="<?= BASE_URL ?>/public/portal" class="hover:text-white">Home</a></li>
                        <li><a href="<?= BASE_URL ?>/public/portal/about" class="hover:text-white">About PLIS</a></li>
                        <li><a href="<?= BASE_URL ?>/public/portal/members" class="hover:text-white">SP Members</a></li>
                        <li><a href="<?= BASE_URL ?>/public/portal/documents" class="hover:text-white">Legislative Documents</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="mb-4 text-sm font-semibold uppercase tracking-wider text-white">Records</h3>
                    <ul class="space-y-2 text-sm text-gray-400">
                        <li><a href="<?= BASE_URL ?>/public/portal/documents" class="hover:text-white">Legislative Documents</a></li>
                        <li><a href="<?= BASE_URL ?>/public/portal/contact" class="hover:text-white">Contact Us</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="mb-4 text-sm font-semibold uppercase tracking-wider text-white">Contact</h3>
                    <address class="space-y-3 text-sm not-italic text-gray-300">
                        <p class="flex gap-2">
                            <i class="fa-solid fa-location-dot mt-1 text-gray-400" aria-hidden="true"></i>
                            <span>Pangasinan Provincial Capitol, Capitol Compound, Lingayen, Pangasinan 2401</span>
                        </p>
                        <p class="flex gap-2">
                            <i class="fa-solid fa-phone mt-1 text-gray-400" aria-hidden="true"></i>
                            <a href="tel:+63755425000" class="hover:text-white">(075) 542-5000</a>
                        </p>
                        <p class="flex gap-2">
                            <i class="fa-solid fa-envelope mt-1 text-gray-400" aria-hidden="true"></i>
                            <a href="mailto:info@pangasinan.gov.ph" class="break-all hover:text-white">info@pangasinan.gov.ph</a>
                        </p>
                        <p class="flex gap-2">
                            <i class="fa-regular fa-clock mt-1 text-gray-400" aria-hidden="true"></i>
                            <span>Monday–Friday, 8:00 AM–12:00 PM and 1:00–5:00 PM</span>
                        </p>
                    </address>
                </div>
            </div>

            <div class="mt-8 flex flex-col gap-4 border-t border-gray-800 pt-6 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-gray-500">
                    &copy; <?= date('Y') ?> Sangguniang Panlalawigan of Pangasinan. All rights reserved.
                </p>
            </div>
        </div>
    </footer>

    <!-- Mobile Menu Toggle Script -->
    <?php require __DIR__ . '/attachment-preview-modal.php'; ?>

    <script src="<?= BASE_URL ?>/public/assets/js/document-attachment-preview.js?v=<?= filemtime(__DIR__ . '/../../../public/assets/js/document-attachment-preview.js') ?>"
            data-base-url="<?= htmlspecialchars(BASE_URL) ?>"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            const mobileMenu = document.getElementById('mobileMenu');
            
            if (mobileMenuBtn && mobileMenu) {
                mobileMenuBtn.addEventListener('click', function() {
                    const isExpanded = this.getAttribute('aria-expanded') === 'true';
                    const willExpand = !isExpanded;
                    this.setAttribute('aria-expanded', willExpand);
                    this.setAttribute('aria-label', isExpanded ? 'Open navigation menu' : 'Close navigation menu');
                    mobileMenu.classList.toggle('is-open', willExpand);
                    mobileMenu.setAttribute('aria-hidden', String(!willExpand));
                    mobileMenu.inert = !willExpand;
                });
            }
        });
    </script>

</body>

</html>
