<!doctype html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>LinkedIn Analyzer</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
  <style>
    @media print {
      .no-print { display: none !important; }
    }
  </style>
</head>
<body class="bg-slate-50 text-slate-900">
  <div class="max-w-6xl mx-auto p-6 min-h-0">
    <h1 class="text-3xl font-bold mb-4">تحليل بروفايل LinkedIn</h1>
    <div class="text-sm text-slate-600 mb-6">MVP — Laravel + Blade + Tailwind + Chart.js</div>
    <div class="flex flex-col min-h-0">
      {{ $slot ?? '' }}
      @yield('content')
    </div>
  </div>
</body>
</html>
