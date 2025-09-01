# LinkedIn Analyzer (Laravel Starter)

A Laravel 11 starter to analyze a LinkedIn-like profile, compute scores, render multiple charts, and export a polished PDF.

## What you get
- JSON-based profile import form (quick MVP).
- Job-queued analysis service (ProfileAnalyzerService) → **overall score + subscores + chart data**.
- Blade UI with Tailwind CDN + Chart.js (Radar, Donut/Gauge, Bars, Line Heatmap-like).
- PDF export using **spatie/browsershot** (recommended) or **barryvdh/laravel-dompdf** (fallback).
- Configurable weights in `config/analyzer.php`.
- Sample recommendations ranked by **Impact × Effort**.

## Quick start
1) Create a **fresh Laravel 11** project:

```bash
composer create-project laravel/laravel linkedin-analyzer
cd linkedin-analyzer
```

2) Install packages:

```bash
composer require spatie/browsershot barryvdh/laravel-dompdf maatwebsite/excel mews/purifier
```

> For Browsershot you need **Node + a headless Chromium**. Easiest:

```bash
npm i -D puppeteer
# optional: set PUPPETEER_EXECUTABLE_PATH in .env if needed
```

3) Copy the contents of this repo into your app root **overwriting** when asked (app/, routes/, database/, resources/, config/...).

4) Generate app key and migrate:

```bash
php artisan key:generate
php artisan migrate
```

5) Serve:

```bash
php artisan serve
```

- Open **http://127.0.0.1:8000** → paste JSON example → Analyze.

- Export PDF from the analysis page.


## JSON example (paste in the form)
```json
{
  "name": "Sadi Othman",
  "headline": "Software Engineer | LinkedIn Growth Strategist | ERP Developer",
  "about": "I build ERP modules and help professionals grow on LinkedIn...",
  "location": "Amman, Jordan",
  "industry": "software",
  "followers": 4200,
  "connections": 3800,
  "skills": ["Laravel", "PHP", "MySQL", "LinkedIn Strategy", "ATS", "Data Analysis", "Tailwind CSS", "Chart.js", "SEO"],
  "experiences": [
    {"title": "Software Engineer", "company": "CMTC", "start": "2021-01-01", "end": null, "bullets": ["Built ERP modules", "Improved ops by 20%", "Integrated warehouse & fleet"]},
    {"title": "Freelance Dev", "company": "Self", "start": "2019-01-01", "end": "2020-12-31", "bullets": ["Laravel dashboards", "APIs", "Automation"]}
  ],
  "certifications": ["AWS CP", "Google Data Analytics"],
  "languages": ["Arabic", "English"],
  "recommendations": {"received": 3, "given": 1},
  "posts": [
    {"posted_at": "2025-07-28T10:00:00", "text": "Optimizing LinkedIn SEO tips...", "likes": 120, "comments": 14, "shares": 5},
    {"posted_at": "2025-08-12T20:00:00", "text": "Laravel queue tricks", "likes": 80, "comments": 10, "shares": 3}
  ],
  "target": {"job_title": "Senior Laravel Engineer", "keywords": ["Laravel", "Microservices", "SaaS", "Queues", "Docker", "Redis"], "country": "KSA"}
}
```

## Notes
- This is an MVP scaffold. Extend models/relations as needed (Featured, Publications, etc.).
- For production PDF parity with charts → prefer **Browsershot** route.
- If Browsershot is hard to set up, use DOMPDF version which renders a static summary (no JS charts).

Enjoy! ✨
