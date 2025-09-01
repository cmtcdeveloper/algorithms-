<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\{Profile, Analysis};
use App\Services\ProfileAnalyzerService;
use App\Services\LinkedIn\AnalysisAggregator;

class AnalysisController extends Controller
{
    public function analyze(Request $request, Profile $profile)
    {
        $target = $request->session()->get('target', [
            'job_title' => $request->input('job_title',''),
            'keywords'  => array_filter(array_map('trim', explode(',', $request->input('keywords','')))),
        ]);

        $service = new ProfileAnalyzerService();
        $analysis = $service->analyze($profile, $target);
        return redirect()->route('analyses.show', $analysis->id);
    }

    public function show(Analysis $analysis)
    {
        $analysis->load('profile','items');
        $vm = AnalysisAggregator::build($analysis);
        return view('analyses.show', compact('analysis', 'vm'));
    }
}
