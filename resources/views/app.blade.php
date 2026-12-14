<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>{{ $meta['title'] }}</title>
    <meta name="description" content="{{ $meta['description'] }}">
    @isset($meta['robots'])
        <meta name="robots" content="{{ $meta['robots'] }}">
    @endisset
    @if ($canonical)
        <link rel="canonical" href="{{ $canonical }}">
    @endif

    <meta property="og:title" content="{{ $meta['ogTitle'] ?? $meta['title'] }}">
    <meta property="og:description" content="{{ $meta['ogDescription'] ?? $meta['description'] }}">
    <meta property="og:image" content="{{ $ogImage }}">
    @if ($canonical)
        <meta property="og:url" content="{{ $canonical }}">
    @endif
    <meta property="og:type" content="website">

    @if (! in_array($page, ['home', 'termin', 'terminStornieren', 'ueberUns', 'kontakt', 'leistungen'], true))
        {{-- Legacy Inter from Google Fonts for pages not yet migrated to the self-hosted
             fonts. The pilot (home) and the booking pages (DSGVO: no third parties on that
             flow) use self-hosted fonts and make no Google request. Keep the list in sync
             with PILOT_PAGES in resources/js/legacyFonts.ts, which adds this link on
             client-side navigation to other pages. --}}
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link id="legacy-google-fonts" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    @endif
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">

    <link rel="shortcut icon" href="/favicon.ico" type="image/x-icon">

    @vite(['resources/css/app.css', 'resources/js/app.ts'])
</head>

<body>
    @if ($page === 'home')
        {{-- Page loader, home page only (as in legacy/index.html). Styles: resources/css/loader.css --}}
        <div id="loader-wrapper">
            <div class="loader">
                <svg class="car" width="102" height="40" xmlns="http://www.w3.org/2000/svg">
                    <g transform="translate(2 1)" stroke="#c09e61" fill="none" fill-rule="evenodd" stroke-linecap="round"
                        stroke-linejoin="round">
                        <path class="car__body" d="M47.293 2.375C52.927.792 54.017.805 54.017.805c2.613-.445 6.838-.337 9.42.237l8.381 1.863c2.59.576 6.164 2.606 7.98 4.531l6.348 6.732 6.245 1.877c3.098.508 5.609 3.431 5.609 6.507v4.206c0 .29-2.536 4.189-5.687 4.189H36.808c-2.655 0-4.34-2.1-3.688-4.67 0 0 3.71-19.944 14.173-23.902zM36.5 15.5h54.01"
                            stroke-width="3" />
                        <ellipse class="car__wheel--left" stroke-width="3.2" fill="#0f0f0f" cx="83.493" cy="30.25" rx="6.922"
                            ry="6.808" />
                        <ellipse class="car__wheel--right" stroke-width="3.2" fill="#0f0f0f" cx="46.511" cy="30.25" rx="6.922"
                            ry="6.808" />
                        <path class="car__line car__line--top" d="M22.5 16.5H2.475" stroke-width="3" />
                        <path class="car__line car__line--middle" d="M20.5 23.5H.4755" stroke-width="3" />
                        <path class="car__line car__line--bottom" d="M25.5 9.5h-19" stroke-width="3" />
                    </g>
                </svg>
            </div>
        </div>
        <script>
            (function () {
                function hideLoader() {
                    var loaderWrapper = document.getElementById('loader-wrapper');
                    if (loaderWrapper) {
                        loaderWrapper.style.opacity = '0';
                        setTimeout(function () {
                            loaderWrapper.style.display = 'none';
                        }, 500);
                    }
                }
                // Hide as soon as the page has loaded (the legacy extra 1.5 s delay is removed).
                window.addEventListener('load', hideLoader);
                // Fallback in case the load event doesn't fire (unchanged from legacy).
                setTimeout(hideLoader, 3000);
            })();
        </script>
    @endif

    <div id="app" data-page="{{ $page }}"></div>
</body>

</html>
