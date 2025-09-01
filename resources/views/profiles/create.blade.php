@extends('layouts.app')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
  <div class="bg-white rounded-2xl shadow p-5">
    <h2 class="text-xl font-semibold mb-3">أدخل JSON البروفايل</h2>
    @if($errors->any())
      <div class="bg-red-50 text-red-700 p-3 rounded mb-3">{{ implode(', ', $errors->all()) }}</div>
    @endif
    <form method="POST" action="{{ route('profiles.store') }}" class="space-y-3">
      @csrf
      <textarea name="json" rows="18" class="w-full border rounded-xl p-3 font-mono text-sm" placeholder='JSON هنا'></textarea>
      <button class="px-4 py-2 rounded-xl bg-blue-600 text-white">تحليل الآن</button>
    </form>
    <p class="text-xs text-slate-500 mt-3">الصيغة موجودة في README (مثال جاهز).</p>
  </div>
  <div class="bg-white rounded-2xl shadow p-5">
    <h3 class="font-semibold mb-2">لماذا JSON؟</h3>
    <p class="text-sm leading-6">لأنها أسرع MVP. لاحقًا تضيف حقولًا تفصيلية، رفع CSV/Excel، أو CV نصّي.</p>
    <ul class="list-disc pr-5 mt-3 text-sm space-y-1">
      <li>يتم حفظ البروفايل والتجارب والمنشورات.</li>
      <li>النظام يشغّل التحليل ويعرض النتائج والرسوم.</li>
      <li>يمكن تنزيل PDF يطابق الصفحة (Browsershot) أو نسخة خفيفة.</li>
    </ul>
  </div>
</div>
@endsection
