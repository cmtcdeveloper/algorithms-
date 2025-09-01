<!doctype html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8">
  <style>
    body{ font-family: DejaVu Sans, sans-serif; }
    .box{ border:1px solid #ddd; border-radius:10px; padding:12px; margin-bottom:12px;}
    .muted{ color:#777; font-size:12px;}
    h1{ font-size:22px; margin-bottom:6px;}
    h2{ font-size:18px; margin:14px 0 6px;}
    ol{ padding-right:18px; }
  </style>
</head>
<body>
  <h1>تقرير تحليل البروفايل</h1>
  <div class="muted">تقرير مختصر بدون رسومات (نسخة خفيفة)</div>
  <div class="box">
    <strong>الاسم:</strong> {{ $analysis->profile->name }}<br/>
    <strong>العنوان:</strong> {{ $analysis->profile->headline }}<br/>
    <strong>الموقع:</strong> {{ $analysis->profile->location }} • {{ $analysis->profile->industry }}<br/>
    <strong>السكور العام:</strong> {{ $analysis->overall }}
  </div>
  @php $b = $analysis->breakdown_json ?? []; @endphp
  <div class="box">
    <h2>محاور التقييم</h2>
    <ul>
      <li>جودة البروفايل: {{ $b['profile_quality'] ?? 0 }}</li>
      <li>جودة المحتوى: {{ $b['content_quality'] ?? 0 }}</li>
      <li>النشاط: {{ $b['activity'] ?? 0 }}</li>
      <li>الشبكة: {{ $b['network'] ?? 0 }}</li>
      <li>SEO: {{ $b['seo'] ?? 0 }}</li>
      <li>الموثوقية: {{ $b['trust'] ?? 0 }}</li>
    </ul>
  </div>
  <div class="box">
    <h2>Top Wins & Quick Fixes</h2>
    <ol>
      @foreach($analysis->items as $it)
      <li>
        <strong>{{ $it->title }}</strong> — Impact: {{ $it->impact }} / Effort: {{ $it->effort }}
        <div>{{ $it->text }}</div>
      </li>
      @endforeach
    </ol>
  </div>
</body>
</html>
