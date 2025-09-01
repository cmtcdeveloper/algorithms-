<?php

namespace App\Http\Controllers;

use App\Models\Analysis;
use HeadlessChromium\BrowserFactory;
use Barryvdh\DomPDF\Facade\Pdf;

class PdfController extends Controller
{
    /**
     * تصدير PDF (موصى به) بالتقاط الصفحة مع الرسوم عبر chrome-php/chrome
     */
    public function exportBrowsershot(Analysis $analysis)
    {
        $url = route('analyses.show', $analysis->id);

        $outDir = storage_path('app/reports');
        if (!is_dir($outDir)) {
            @mkdir($outDir, 0775, true);
        }
        $path = $outDir . DIRECTORY_SEPARATOR . 'analysis-' . $analysis->id . '.pdf';

        // مسار Chrome من .env أو المسارات الشائعة
        $chromePath = $this->getChromePath();

        $browserFactory = new BrowserFactory($chromePath);
        $browser = $browserFactory->createBrowser([
            'headless'    => true,
            'noSandbox'   => true,
            'userDataDir' => storage_path('app/chrome-user'),
            'windowSize'  => [1280, 1800],
            'customFlags' => ['--disable-gpu','--no-zygote','--disable-setuid-sandbox'],
        ]);

        try {
            $page = $browser->createPage();
            $page->navigate($url)->waitForNavigation();

            // انتظر اكتمال الرسوم (أضف window.__chartsReady=true في الـBlade بعد آخر تشارت)
            try { $page->waitForFunction('window.__chartsReady === true', 7000); } catch (\Throwable $e) { usleep(700000); }

            $pdf = $page->pdf([
                'printBackground'     => true,
                'displayHeaderFooter' => false,
                'paperWidth'          => 8.27,  // A4
                'paperHeight'         => 11.69, // A4
                'marginTop'           => 10,
                'marginBottom'        => 10,
                'marginLeft'          => 10,
                'marginRight'         => 10,
            ]);

            $pdf->saveToFile($path);
        } finally {
            $browser->close();
        }

        return response()->download($path)->deleteFileAfterSend(true);
    }

    /**
     * بديل خفيف (DOMPDF) بدون رسوم
     */
    public function exportDomPdf(Analysis $analysis)
    {
        $pdf = Pdf::loadView('analyses.pdf-lite', [
            'analysis' => $analysis->load('profile', 'recommendations'),
        ])->setPaper('a4');

        return $pdf->download('analysis-' . $analysis->id . '-lite.pdf');
    }

    /**
     * إيجاد مسار Chrome
     */
    protected function getChromePath(): string
    {
        $candidates = array_filter([
            env('CHROME_PATH'),
            env('PUPPETEER_EXECUTABLE_PATH'),
            'C:\Program Files\Google\Chrome\Application\chrome.exe',
            'C:\Program Files (x86)\Google\Chrome\Application\chrome.exe',
            '/usr/bin/google-chrome',
            '/usr/bin/chromium-browser',
            '/usr/bin/chromium',
        ]);
        foreach ($candidates as $p) {
            if ($p && file_exists($p)) return $p;
        }
        return 'chrome'; // سيبحث عنه في PATH
    }
}
