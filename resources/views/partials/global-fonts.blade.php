<!-- Unified Global Editorial Typography (Udemy Sans / Inter System) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,300..800;1,14..32,400..600&family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style id="dcGlobalFontsStyle">
    :root {
        --dc-font-sans: 'Inter', -apple-system, BlinkMacSystemFont, 'SF Pro Text', 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        --dc-font-heading: 'Inter', -apple-system, BlinkMacSystemFont, 'SF Pro Display', 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        --dc-font-mono: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        --bs-body-font-family: var(--dc-font-sans);
    }

    html, body {
        font-family: var(--dc-font-sans) !important;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
        text-rendering: optimizeLegibility;
        font-feature-settings: "cv02", "cv03", "cv04", "cv11";
        letter-spacing: -0.004em;
        line-height: 1.5;
    }

    h1, h2, h3, h4, h5, h6,
    .h1, .h2, .h3, .h4, .h5, .h6,
    .navbar-brand, .dc-brand, .dc-sidebar-brand, .display-font, .section-card-title {
        font-family: var(--dc-font-heading) !important;
        letter-spacing: -0.018em;
    }

    input, button, select, textarea, optgroup,
    .btn, .form-control, .form-select, .nav-link,
    .dropdown-item, .card, .modal, table {
        font-family: var(--dc-font-sans);
    }

    .font-monospace, code, pre, kbd, samp {
        font-family: var(--dc-font-mono) !important;
        letter-spacing: 0.01em;
    }
</style>
