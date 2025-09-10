@extends('layouts.app')

@section('content')
@php
  $p = $analysis->profile;
@endphp
@php
// نضمن وجود كل المفاتيح لتفادي Undefined array key
$vm = array_replace_recursive([
  'overall_score' => 0,
  'kpis' => [
    'overall' => 0, 'seo' => 0, 'completeness' => 0,
    'skills' => 0, 'activity' => 0, 'engagement' => 0,
    'network' => 0, 'consistency' => 0,
  ],
  'analytics' => [
    'top_keywords' => [],
    'weekly_trend' => [],
    'engagement_by_type' => ['text' => 0, 'image' => 0, 'video' => 0, 'article' => 0],
    'keyword_coverage' => ['covered' => 0, 'missing' => 0],
    'skills_comparison' => ['present' => [], 'missing' => []],
    'followers_growth' => [],
    'scatter_data' => [],
    // مصفوفة 7x24 للنشاط (أيام × ساعات) افتراضيًا كلها صفر
    'activity_heatmap' => array_fill(0, 7, array_fill(0, 24, 0)),
  ],
  'recommendations' => [],
], is_array($vm ?? null) ? $vm : []);
@endphp
  

<!-- Header Section -->
<div class="no-print mb-6 flex items-center justify-between">
  <div class="flex items-center gap-3">
    <a href="{{ route('profiles.create') }}" class="px-4 py-2 rounded-xl bg-slate-600 text-white hover:bg-slate-700 transition-colors">
      <span class="ml-2">←</span> العودة
    </a>
  </div>
  <div class="flex items-center gap-3">
    <a href="{{ route('analyses.pdf', $analysis->id) }}" class="px-4 py-2 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 transition-colors">
      تنزيل PDF (موصى به)
    </a>
    <a href="{{ route('analyses.pdf-lite', $analysis->id) }}" class="px-4 py-2 rounded-xl bg-slate-700 text-white hover:bg-slate-800 transition-colors">
      تنزيل PDF خفيف
    </a>
  </div>
</div>

<!-- Profile Header -->
<div class="bg-white rounded-2xl shadow-lg p-6 mb-6">
  <div class="flex items-center justify-between">
    <div>
      <h1 class="text-3xl font-bold text-gray-900">{{ $p->name }}</h1>
      <div class="text-xl text-gray-600 mt-1">{{ $p->headline }}</div>
      <div class="text-gray-500 mt-2">{{ $p->location }} • {{ $p->industry }}</div>
    </div>
    <div class="text-center">
      <div class="text-5xl font-black text-emerald-600">{{ $vm['overall_score'] }}</div>
      <div class="text-gray-500 text-lg">النتيجة الإجمالية</div>
      <div class="mt-2">
        <div class="w-32 h-32 relative">
          <svg class="w-32 h-32 transform -rotate-90" viewBox="0 0 32 32">
            <circle cx="16" cy="16" r="14" fill="none" stroke="#e5e7eb" stroke-width="2"/>
            <circle cx="16" cy="16" r="14" fill="none" stroke="#10b981" stroke-width="2" 
                    stroke-dasharray="{{ 2 * pi() * 14 }}" 
                    stroke-dashoffset="{{ 2 * pi() * 14 * (1 - $vm['overall_score'] / 100) }}"
                    stroke-linecap="round"/>
          </svg>
          <div class="absolute inset-0 flex items-center justify-center">
            <span class="text-2xl font-bold text-gray-900">{{ $vm['overall_score'] }}%</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- KPI Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-8">
  <div class="bg-white rounded-xl shadow-lg p-4 text-center">
    <div class="text-2xl font-bold text-emerald-600">{{ $vm['kpis']['overall'] }}</div>
    <div class="text-sm text-gray-600">الإجمالي</div>
    <div class="mt-2 w-full bg-gray-200 rounded-full h-2">
      <div class="bg-emerald-600 h-2 rounded-full" style="width: {{ $vm['kpis']['overall'] }}%"></div>
    </div>
  </div>
  
  <div class="bg-white rounded-xl shadow-lg p-4 text-center">
    <div class="text-2xl font-bold text-blue-600">{{ $vm['kpis']['seo'] }}</div>
    <div class="text-sm text-gray-600">SEO</div>
    <div class="mt-2 w-full bg-gray-200 rounded-full h-2">
      <div class="bg-blue-600 h-2 rounded-full" style="width: {{ $vm['kpis']['seo'] }}%"></div>
    </div>
  </div>
  
  <div class="bg-white rounded-xl shadow-lg p-4 text-center">
    <div class="text-2xl font-bold text-purple-600">{{ $vm['kpis']['completeness'] }}</div>
    <div class="text-sm text-gray-600">اكتمال الملف</div>
    <div class="mt-2 w-full bg-gray-200 rounded-full h-2">
      <div class="bg-purple-600 h-2 rounded-full" style="width: {{ $vm['kpis']['completeness'] }}%"></div>
    </div>
  </div>
  
  <div class="bg-white rounded-xl shadow-lg p-4 text-center">
    <div class="text-2xl font-bold text-orange-600">{{ $vm['kpis']['skills'] }}</div>
    <div class="text-sm text-gray-600">المهارات</div>
    <div class="mt-2 w-full bg-gray-200 rounded-full h-2">
      <div class="bg-orange-600 h-2 rounded-full" style="width: {{ $vm['kpis']['skills'] }}%"></div>
    </div>
  </div>
  
  <div class="bg-white rounded-xl shadow-lg p-4 text-center">
    <div class="text-2xl font-bold text-green-600">{{ $vm['kpis']['activity'] }}</div>
    <div class="text-sm text-gray-600">النشاط</div>
    <div class="mt-2 w-full bg-gray-200 rounded-full h-2">
      <div class="bg-green-600 h-2 rounded-full" style="width: {{ $vm['kpis']['activity'] }}%"></div>
    </div>
  </div>
  
  <div class="bg-white rounded-xl shadow-lg p-4 text-center">
    <div class="text-2xl font-bold text-red-600">{{ $vm['kpis']['engagement'] }}</div>
    <div class="text-sm text-gray-600">التفاعل</div>
    <div class="mt-2 w-full bg-gray-200 rounded-full h-2">
      <div class="bg-red-600 h-2 rounded-full" style="width: {{ $vm['kpis']['engagement'] }}%"></div>
    </div>
  </div>
</div>

<!-- Charts Grid with Bounded Heights -->
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 auto-rows-fr mb-8">
  
  <!-- Radar Chart: Evaluation Dimensions -->
  <div class="chart-card relative rounded-2xl bg-white p-4 shadow h-64 md:h-72 xl:h-80 overflow-hidden">
    <h3 class="text-sm mb-2">أبعاد التقييم</h3>
    <canvas id="radarChart" class="absolute inset-0 w-full h-full"></canvas>
  </div>
  
  <!-- Bar Chart: Top Keywords -->
  <div class="chart-card relative rounded-2xl bg-white p-4 shadow h-64 md:h-72 xl:h-80 overflow-hidden">
    <h3 class="text-sm mb-2">الكلمات المفتاحية الأكثر تكرارًا</h3>
    <canvas id="keywordsChart" class="absolute inset-0 w-full h-full"></canvas>
  </div>
  
  <!-- Line Chart: Weekly Posting Trend -->
  <div class="chart-card relative rounded-2xl bg-white p-4 shadow h-64 md:h-72 xl:h-80 overflow-hidden">
    <h3 class="text-sm mb-2">معدل النشر الأسبوعي</h3>
    <canvas id="weeklyTrendChart" class="absolute inset-0 w-full h-full"></canvas>
  </div>
  
  <!-- Horizontal Bar: Engagement by Content Type -->
  <div class="chart-card relative rounded-2xl bg-white p-4 shadow h-64 md:h-72 xl:h-80 overflow-hidden">
    <h3 class="text-sm mb-2">التفاعل حسب نوع المحتوى</h3>
    <canvas id="engagementTypeChart" class="absolute inset-0 w-full h-full"></canvas>
  </div>
  
  <!-- Doughnut: Keyword Coverage -->
  <div class="chart-card relative rounded-2xl bg-white p-4 shadow h-64 md:h-72 xl:h-80 overflow-hidden">
    <h3 class="text-sm mb-2">تغطية الكلمات المستهدفة</h3>
    <canvas id="keywordCoverageChart" class="absolute inset-0 w-full h-full"></canvas>
  </div>
  
  <!-- Bar: Present vs Missing Skills -->
  <div class="chart-card relative rounded-2xl bg-white p-4 shadow h-64 md:h-72 xl:h-80 overflow-hidden">
    <h3 class="text-sm mb-2">مطابقة المهارات</h3>
    <canvas id="skillsComparisonChart" class="absolute inset-0 w-full h-full"></canvas>
  </div>
  
  <!-- Semi-doughnut: Engagement Rate Gauge -->
  <div class="chart-card relative rounded-2xl bg-white p-4 shadow h-64 md:h-72 xl:h-80 overflow-hidden">
    <h3 class="text-sm mb-2">معدل التفاعل</h3>
    <canvas id="engagementGaugeChart" class="absolute inset-0 w-full h-full"></canvas>
  </div>
  
  <!-- Stacked Bar: Keyword Distribution -->
  <div class="chart-card relative rounded-2xl bg-white p-4 shadow h-64 md:h-72 xl:h-80 overflow-hidden">
    <h3 class="text-sm mb-2">توزيع الكلمات المفتاحية</h3>
    <canvas id="keywordDistributionChart" class="absolute inset-0 w-full h-full"></canvas>
  </div>
  
  <!-- Activity Heatmap -->
  <div class="chart-card relative rounded-2xl bg-white p-4 shadow h-64 md:h-72 xl:h-80 overflow-hidden">
    <h3 class="text-sm mb-2">سجلّ النشاط (أيام × ساعات)</h3>
    <div id="activityHeatmap" class="absolute inset-0 w-full h-full flex items-center justify-center">
      <div class="text-gray-500 text-sm">تحميل خريطة النشاط...</div>
    </div>
  </div>
  
  <!-- Line: Followers Growth -->
  <div class="chart-card relative rounded-2xl bg-white p-4 shadow h-64 md:h-72 xl:h-80 overflow-hidden">
    <h3 class="text-sm mb-2">نمو المتابعين (تقديري)</h3>
    <canvas id="followersGrowthChart" class="absolute inset-0 w-full h-full"></canvas>
  </div>
  
  <!-- Bar: Top Recommendations -->
  <div class="chart-card relative rounded-2xl bg-white p-4 shadow h-64 md:h-72 xl:h-80 overflow-hidden">
    <h3 class="text-sm mb-2">أعلى التوصيات</h3>
    <canvas id="recommendationsChart" class="absolute inset-0 w-full h-full"></canvas>
  </div>
  
  <!-- Scatter: Posting Frequency vs Engagement -->
  <div class="chart-card relative rounded-2xl bg-white p-4 shadow h-64 md:h-72 xl:h-80 overflow-hidden">
    <h3 class="text-sm mb-2">العلاقة بين تكرار النشر والتفاعل</h3>
    <canvas id="scatterChart" class="absolute inset-0 w-full h-full"></canvas>
  </div>
</div>

<!-- Recommendations Section -->
<div class="bg-white rounded-2xl shadow-lg p-6 mb-6">
  <h3 class="text-xl font-semibold mb-4 text-gray-900">التوصيات القابلة للتنفيذ</h3>
  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
  {{-- قبل التكرار مباشرة --}}
@php
  $recs = $vm['recommendations'] ?? [];
@endphp

@forelse($recs as $index => $rec)
  <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
    <div class="flex items-start justify-between mb-2">
      <h4 class="font-semibold text-gray-900">{{ $rec['title'] ?? '—' }}</h4>
      <div class="flex items-center gap-2">
        <span class="px-2 py-1 text-xs rounded-full {{ ($rec['impact'] ?? 0) >= 8 ? 'bg-red-100 text-red-800' : (($rec['impact'] ?? 0) >= 5 ? 'bg-orange-100 text-orange-800' : 'bg-green-100 text-green-800') }}">
          التأثير: {{ $rec['impact'] ?? 0 }}
        </span>
        <span class="px-2 py-1 text-xs rounded-full {{ ($rec['effort'] ?? 0) <= 3 ? 'bg-green-100 text-green-800' : (($rec['effort'] ?? 0) <= 6 ? 'bg-orange-100 text-orange-800' : 'bg-red-100 text-red-800') }}">
          الجهد: {{ $rec['effort'] ?? 0 }}
        </span>
      </div>
    </div>
    <p class="text-gray-600 text-sm">{{ $rec['text'] ?? '' }}</p>
    <div class="mt-2 text-xs text-gray-500">الأولوية: {{ $rec['priority'] ?? 0 }}</div>
  </div>
@empty
  <div class="text-gray-500 text-sm p-3">لا توجد توصيات حالياً.</div>
@endforelse

  </div>
</div>

<!-- Profile Summary & Gaps -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
  <div class="bg-white rounded-2xl shadow-lg p-6">
    <h3 class="text-xl font-semibold mb-4 text-gray-900">النبذة</h3>
    <p class="whitespace-pre-line leading-7 text-gray-700">{{ $p->about ?: 'لا توجد نبذة متاحة' }}</p>
  </div>
  
  <div class="bg-white rounded-2xl shadow-lg p-6">
    <h3 class="text-xl font-semibold mb-4 text-gray-900">الفجوات</h3>
    <div class="space-y-3">
      @if(count($vm['analytics']['skills_comparison']['missing']) > 0)
      <div>
        <h4 class="font-medium text-gray-900 mb-2">المهارات المفقودة:</h4>
        <div class="flex flex-wrap gap-2">
          @foreach($vm['analytics']['skills_comparison']['missing'] as $skill)
          <span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-sm">{{ $skill }}</span>
          @endforeach
        </div>
      </div>
      @endif
      
      @if($vm['analytics']['keyword_coverage']['missing'] > 0)
      <div>
        <h4 class="font-medium text-gray-900 mb-2">الكلمات المفتاحية المفقودة:</h4>
        <span class="text-red-600 font-medium">{{ $vm['analytics']['keyword_coverage']['missing'] }} كلمة</span>
      </div>
      @endif
      
      @if($vm['kpis']['completeness'] < 80)
      <div>
        <h4 class="font-medium text-gray-900 mb-2">اكتمال الملف:</h4>
        <span class="text-orange-600 font-medium">يحتاج تحسين ({{ $vm['kpis']['completeness'] }}%)</span>
      </div>
      @endif
    </div>
  </div>
</div>

<!-- CSS Helper for Chart Cards -->
<style>
  .chart-card canvas { 
    display: block; 
    width: 100% !important; 
    height: 100% !important; 
  }
</style>

<script>
document.addEventListener('DOMContentLoaded', function(){
  // Chart management system
  window.__charts = window.__charts || {};
  
  function mountChart(id, config) {
    const ctx = document.getElementById(id).getContext('2d');
    if (window.__charts[id]) window.__charts[id].destroy();
    window.__charts[id] = new Chart(ctx, config);
  }
  
  // Debounced resize handler
  let __r;
  window.addEventListener('resize', () => {
    clearTimeout(__r);
    __r = setTimeout(() => {
      Object.values(window.__charts).forEach(ch => ch.resize());
    }, 150);
  });
  
  // Intersection Observer for off-screen charts
  function whenVisible(el, cb){ cb(); }  // أرسم التشارت فورًا بدون مراقبة


  // Convert PHP data to JavaScript
  const vm = @json($vm);
  
  // Chart.js global defaults
  Chart.defaults.font.family = 'system-ui, -apple-system, sans-serif';
  Chart.defaults.color = '#6b7280';
  
  // 1. Radar Chart: Evaluation Dimensions
  whenVisible(document.getElementById('radarChart'), () => {
    mountChart('radarChart', {
      type: 'radar',
      data: {
        labels: ['SEO', 'اكتمال الملف', 'المهارات', 'النشاط', 'التفاعل', 'الشبكة', 'الاتساق'],
        datasets: [{
          label: 'النتيجة',
          data: [
            vm.kpis.seo,
            vm.kpis.completeness,
            vm.kpis.skills,
            vm.kpis.activity,
            vm.kpis.engagement,
            vm.kpis.network,
            vm.kpis.consistency
          ],
          fill: true,
          backgroundColor: 'rgba(59, 130, 246, 0.2)',
          borderColor: 'rgb(59, 130, 246)',
          borderWidth: 2,
          pointBackgroundColor: 'rgb(59, 130, 246)',
          pointBorderColor: '#fff',
          pointHoverBackgroundColor: '#fff',
          pointHoverBorderColor: 'rgb(59, 130, 246)'
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 250 },
        plugins: { legend: { position: 'top' } },
        layout: { padding: 4 },
        scales: {
          r: {
            suggestedMin: 0,
            suggestedMax: 100,
            ticks: {
              stepSize: 20
            }
          }
        }
      }
    });
  });
  
  // 2. Top Keywords Chart
  whenVisible(document.getElementById('keywordsChart'), () => {
    const keywordLabels = Object.keys(vm.analytics.top_keywords);
    const keywordData = Object.values(vm.analytics.top_keywords);
    mountChart('keywordsChart', {
      type: 'bar',
      data: {
        labels: keywordLabels,
        datasets: [{
          label: 'العدد',
          data: keywordData,
          backgroundColor: 'rgba(16, 185, 129, 0.8)',
          borderColor: 'rgb(16, 185, 129)',
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 250 },
        plugins: { legend: { position: 'top' } },
        layout: { padding: 4 },
        indexAxis: 'y',
        scales: {
          x: {
            beginAtZero: true
          }
        }
      }
    });
  });
  
  // 3. Weekly Trend Chart
  whenVisible(document.getElementById('weeklyTrendChart'), () => {
    const weeklyLabels = vm.analytics.weekly_trend.map(item => `الأسبوع ${item.week}`);
    const weeklyData = vm.analytics.weekly_trend.map(item => item.posts);
    mountChart('weeklyTrendChart', {
      type: 'line',
      data: {
        labels: weeklyLabels,
        datasets: [{
          label: 'المنشورات',
          data: weeklyData,
          borderColor: 'rgb(168, 85, 247)',
          backgroundColor: 'rgba(168, 85, 247, 0.1)',
          borderWidth: 3,
          fill: true,
          tension: 0.4
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 250 },
        plugins: { legend: { position: 'top' } },
        layout: { padding: 4 },
        scales: {
          y: {
            beginAtZero: true
          }
        }
      }
    });
  });
  
  // 4. Engagement by Content Type
  whenVisible(document.getElementById('engagementTypeChart'), () => {
    const contentLabels = Object.keys(vm.analytics.engagement_by_type);
    const contentData = Object.values(vm.analytics.engagement_by_type);
    mountChart('engagementTypeChart', {
      type: 'bar',
      data: {
        labels: contentLabels,
        datasets: [{
          label: 'معدل التفاعل',
          data: contentData,
          backgroundColor: 'rgba(245, 158, 11, 0.8)',
          borderColor: 'rgb(245, 158, 11)',
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 250 },
        plugins: { legend: { position: 'top' } },
        layout: { padding: 4 },
        indexAxis: 'y',
        scales: {
          x: {
            beginAtZero: true
          }
        }
      }
    });
  });
  
  // 5. Keyword Coverage Doughnut
  whenVisible(document.getElementById('keywordCoverageChart'), () => {
    mountChart('keywordCoverageChart', {
      type: 'doughnut',
      data: {
        labels: ['مغطى', 'مفقود'],
        datasets: [{
          data: [vm.analytics.keyword_coverage.covered, vm.analytics.keyword_coverage.missing],
          backgroundColor: ['rgba(16, 185, 129, 0.8)', 'rgba(239, 68, 68, 0.8)'],
          borderColor: ['rgb(16, 185, 129)', 'rgb(239, 68, 68)'],
          borderWidth: 2
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 250 },
        plugins: { legend: { position: 'bottom' } },
        layout: { padding: 4 }
      }
    });
  });
  
  // 6. Skills Comparison Chart
  whenVisible(document.getElementById('skillsComparisonChart'), () => {
    mountChart('skillsComparisonChart', {
      type: 'bar',
      data: {
        labels: ['موجود', 'مفقود'],
        datasets: [{
          label: 'المهارات',
          data: [vm.analytics.skills_comparison.present.length, vm.analytics.skills_comparison.missing.length],
          backgroundColor: ['rgba(16, 185, 129, 0.8)', 'rgba(239, 68, 68, 0.8)'],
          borderColor: ['rgb(16, 185, 129)', 'rgb(239, 68, 68)'],
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 250 },
        plugins: { legend: { position: 'top' } },
        layout: { padding: 4 },
        scales: {
          y: {
            beginAtZero: true
          }
        }
      }
    });
  });
  
  // 7. Engagement Gauge (Semi-doughnut)
  whenVisible(document.getElementById('engagementGaugeChart'), () => {
    mountChart('engagementGaugeChart', {
      type: 'doughnut',
      data: {
        labels: ['معدل التفاعل', 'المتبقي'],
        datasets: [{
          data: [vm.kpis.engagement, 100 - vm.kpis.engagement],
          backgroundColor: ['rgba(239, 68, 68, 0.8)', 'rgba(229, 231, 235, 0.5)'],
          borderColor: ['rgb(239, 68, 68)', 'rgb(229, 231, 235)'],
          borderWidth: 2
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 250 },
        plugins: { legend: { position: 'top' } },
        layout: { padding: 4 },
        cutout: '70%',
        circumference: 180,
        rotation: 270
      }
    });
  });
  
  // 8. Keyword Distribution Chart
  whenVisible(document.getElementById('keywordDistributionChart'), () => {
    const distributionLabels = ['العنوان', 'النبذة', 'الخبرات'];
    const distributionData = [
      vm.kpis.seo * 0.4,
      vm.kpis.seo * 0.35,
      vm.kpis.seo * 0.25
    ];
    mountChart('keywordDistributionChart', {
      type: 'bar',
      data: {
        labels: distributionLabels,
        datasets: [{
          label: 'توزيع الكلمات المفتاحية',
          data: distributionData,
          backgroundColor: 'rgba(59, 130, 246, 0.8)',
          borderColor: 'rgb(59, 130, 246)',
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 250 },
        plugins: { legend: { position: 'top' } },
        layout: { padding: 4 },
        scales: {
          y: {
            beginAtZero: true
          }
        }
      }
    });
  });
  
  // 9. Activity Heatmap (Simple grid)
  whenVisible(document.getElementById('activityHeatmap'), () => {
    const heatmapContainer = document.getElementById('activityHeatmap');
    const days = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    const hours = Array.from({length: 24}, (_, i) => i);
    
    let heatmapHTML = '<div class="grid grid-cols-25 gap-1 w-full h-full">';
    heatmapHTML += '<div class="text-xs text-gray-500 text-center">اليوم/الساعة</div>';
    hours.forEach(hour => {
      heatmapHTML += `<div class="text-xs text-gray-500 text-center">${hour}:00</div>`;
    });
    
    days.forEach((day, dayIndex) => {
      heatmapHTML += `<div class="text-xs text-gray-500 text-center">${day}</div>`;
      hours.forEach(hour => {
        const activity = vm.analytics.activity_heatmap[dayIndex][hour];
        const intensity = Math.min(activity / 10, 1);
        const bgColor = `rgba(59, 130, 246, ${intensity * 0.8})`;
        heatmapHTML += `<div class="w-3 h-3 rounded-sm" style="background-color: ${bgColor}"></div>`;
      });
    });
    heatmapHTML += '</div>';
    heatmapContainer.innerHTML = heatmapHTML;
  });
  
  // 10. Followers Growth Chart
  whenVisible(document.getElementById('followersGrowthChart'), () => {
    const growthLabels = vm.analytics.followers_growth.map(item => `الشهر ${item.month}`);
    const growthData = vm.analytics.followers_growth.map(item => item.followers);
    mountChart('followersGrowthChart', {
      type: 'line',
      data: {
        labels: growthLabels,
        datasets: [{
          label: 'المتابعون',
          data: growthData,
          borderColor: 'rgb(16, 185, 129)',
          backgroundColor: 'rgba(16, 185, 129, 0.1)',
          borderWidth: 3,
          fill: true,
          tension: 0.4
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 250 },
        plugins: { legend: { position: 'top' } },
        layout: { padding: 4 },
        scales: {
          y: {
            beginAtZero: true
          }
        }
      }
    });
  });
  
  // 11. Top Recommendations Chart
  whenVisible(document.getElementById('recommendationsChart'), () => {
    const recLabels = vm.recommendations.slice(0, 8).map(rec => rec.title.substring(0, 20) + '...');
    const recData = vm.recommendations.slice(0, 8).map(rec => rec.priority);
    mountChart('recommendationsChart', {
      type: 'bar',
      data: {
        labels: recLabels,
        datasets: [{
          label: 'الأولوية',
          data: recData,
          backgroundColor: 'rgba(168, 85, 247, 0.8)',
          borderColor: 'rgb(168, 85, 247)',
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 250 },
        plugins: { legend: { position: 'top' } },
        layout: { padding: 4 },
        indexAxis: 'y',
        scales: {
          x: {
            beginAtZero: true
          }
        }
      }
    });
  });
  
  // 12. Scatter Chart
  whenVisible(document.getElementById('scatterChart'), () => {
    mountChart('scatterChart', {
      type: 'scatter',
      data: {
        datasets: [{
          label: 'النشاط',
          data: vm.analytics.scatter_data.map(item => ({
            x: item.frequency,
            y: item.engagement
          })),
          backgroundColor: 'rgba(245, 158, 11, 0.6)',
          borderColor: 'rgb(245, 158, 11)',
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 250 },
        plugins: { legend: { position: 'top' } },
        layout: { padding: 4 },
        scales: {
          x: {
            title: {
              display: true,
              text: 'تكرار النشر'
            },
            beginAtZero: true
          },
          y: {
            title: {
              display: true,
              text: 'معدل التفاعل'
            },
            beginAtZero: true
          }
        }
      }
    });
  });
});
</script>

<style>
.grid-cols-25 {
  grid-template-columns: repeat(25, minmax(0, 1fr));
}
</style>
@endsection
