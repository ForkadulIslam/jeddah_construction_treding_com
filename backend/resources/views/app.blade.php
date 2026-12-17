<!doctype html>
<html lang="en" dir="ltr">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ config('company.short_en') }} Construction & Trading | Jeddah, Saudi Arabia</title>
    <meta
      name="description"
      content="Complete building construction, custom steel & aluminum workshop fabrication, and building materials supply in Jeddah, Saudi Arabia."
    />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap"
      rel="stylesheet"
    />
    <script>
      window.__COMPANY_CONFIG__ = @json(config('company'));
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
  </head>
  <body class="bg-[#F8F6F2] text-slate-900 antialiased selection:bg-[#C28E3B]/20 selection:text-slate-900">
    <div id="app"></div>
  </body>
</html>
