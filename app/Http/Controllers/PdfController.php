<?php

namespace App\Http\Controllers;

use App\Models\Analysis;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use HeadlessChromium\BrowserFactory;
use Barryvdh\DomPDF\Facade\Pdf;

class PdfController extends Controller
{
    /**
     * التصدير الموصى به: التقاط الـ Blade مع الرسوم (Chart.js) عبر Chrome headless
     */
    public function exportBrowsershot(Analysis $analysis)
    {
        // URL لصفحة التقرير نفسها (تحتوي الرسوم)
        $url = route('analyses.show', $analysis->id);

        // مسار المتصفح من .env أو محاولة تلقائية
        $chromePath = env('CHROME_PATH');

        $factory = $chromePath
            ? new BrowserFactory($chromePath)
            : new BrowserFactory(); // سيحاول اكتشافه تلقائياً

        // بروفايل مؤقت للمتصفح
        $userDataDir = storage_path('app/chrome-user-'.Str::random(10));
        if (! is_dir($userDataDir)) {
            @mkdir($userDataDir, 0777, true);
        }

        // مجلد الإخراج
        $outDir = storage_path('app/public/reports');
        if (! is_dir($outDir)) {
            @mkdir($outDir, 0777, true);
        }
        $outPath = $outDir . '/analysis-'.$analysis->id.'-'.date('Ymd-His').'.pdf';

        try {
            // شغّل المتصفح مع أعلام مناسبة للوندوز/سيرفر
            $browser = $factory->createBrowser([
                'headless'       => true,
                'startupTimeout' => 60,
                'userDataDir'    => $userDataDir,
                'windowSize'     => [1280, 1800],
                // تمرير أعلام إضافية لسطر أوامر كروم
                'customFlags'    => [
                    '--headless=new',
                    '--disable-gpu',
                    '--disable-dev-shm-usage',
                    '--disable-software-rasterizer',
                    '--no-first-run',
                    '--no-default-browser-check',
                    '--disable-extensions',
                    '--hide-scrollbars',
                    '--font-render-hinting=none',
                    '--no-crashpad',
                    '--disable-crash-reporter',
                ],
                // لو كنت على بيئة Docker/Linux دون صلاحيات: فعّل التالي
                // 'noSandbox'      => true,
                // 'envVariables'   => ['DISPLAY' => ':0'], // للينُكس فقط عند الحاجة
                // للتشخيص:
                // 'debugLogger'    => 'php://stderr',
            ]);

            try {
                $page = $browser->createPage();

                // انتقل إلى صفحة التقرير
                $page->navigate($url)->waitForNavigation();

                // انتظر اكتمال رسم الشارتس (إن رغبت، انتظر عنصر معين)
                // small grace period:
                usleep(800000); // 0.8 ثانية

                // اطبع PDF مع الخلفيات (لألوان الشارتس/الـ CSS)
                $pdf = $page->pdf([
                    'printBackground' => true,
                    'displayHeaderFooter' => false,
                    'preferCSSPageSize' => true,
                    // 'marginTop' => 0, 'marginBottom' => 0, 'marginLeft' => 0, 'marginRight' => 0,
                ])->getStream();

                // خزّن الملف
                Storage::put('public/reports/'.basename($outPath), $pdf);

            } finally {
                // اغلق المتصفح مهما حدث
                $browser->close();
            }

            // أعِد التنزيل
            return response()->download($outPath);

        } catch (\Throwable $e) {
            Log::error('Chrome PDF failed', ['err' => $e->getMessage()]);
            // رجوع تلقائي لطريقة DomPDF
            return $this->exportDomPdf($analysis);
        }
    }

    /**
     * بديل خفيف: DomPDF (بدون تشغيل متصفح)
     */
    public function exportDomPdf(Analysis $analysis)
    {
        $pdf = Pdf::loadView('analyses.show', ['analysis' => $analysis])
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true]);
        return $pdf->download('analysis-'.$analysis->id.'.pdf');
    }
}
