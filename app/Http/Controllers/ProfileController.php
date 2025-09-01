<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\{Profile, Experience, Post};
use App\Services\ProfileAnalyzerService; // ← مهم!

class ProfileController extends Controller
{
    public function create()
    {
        return view('profiles.create');
    }

    public function store(Request $request)
{
    $data = $request->validate(['json' => 'required|string']);
    $payload = json_decode($data['json'], true);
    if (!$payload) return back()->withErrors(['json' => 'Invalid JSON']);

    // 1) إنشاء البروفايل
    $profile = Profile::create([
        'name' => $payload['name'] ?? 'Unknown',
        'headline' => $payload['headline'] ?? '',
        'about' => $payload['about'] ?? '',
        'location' => $payload['location'] ?? '',
        'industry' => $payload['industry'] ?? 'software',
        'followers' => $payload['followers'] ?? 0,
        'connections' => $payload['connections'] ?? 0,
        'skills_json' => $payload['skills'] ?? [],
        'recommendations_received' => $payload['recommendations']['received'] ?? 0,
        'recommendations_given' => $payload['recommendations']['given'] ?? 0,
        'languages_json' => $payload['languages'] ?? [],
    ]);

    // 2) التجارب
    foreach (($payload['experiences'] ?? []) as $xp) {
        Experience::create([
            'profile_id' => $profile->id,
            'title' => $xp['title'] ?? '',
            'company' => $xp['company'] ?? '',
            'start' => $xp['start'] ?? null,
            'end' => $xp['end'] ?? null,
            'bullets_json' => $xp['bullets'] ?? [],
        ]);
    }

    // 3) المنشورات
    foreach (($payload['posts'] ?? []) as $pp) {
        Post::create([
            'profile_id' => $profile->id,
            'posted_at' => $pp['posted_at'] ?? null,
            'text'      => $pp['text'] ?? '',
            'likes'     => $pp['likes'] ?? 0,
            'comments'  => $pp['comments'] ?? 0,
            'shares'    => $pp['shares'] ?? 0,
        ]);
    }

    // 4) التحليل هنا مباشرة
    $target = $payload['target'] ?? [];
    $analysis = app(\App\Services\ProfileAnalyzerService::class)->analyze($profile, $target);

    // 5) توجيه إلى صفحة العرض (لا تستخدم analyses.run أبداً)
    return redirect()->route('analyses.show', $analysis->id);
}

}
