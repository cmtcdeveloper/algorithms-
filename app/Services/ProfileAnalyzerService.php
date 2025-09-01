<?php

namespace App\Services;

use App\Models\{Profile, Analysis, RecommendationItem, Post};
use Illuminate\Support\Arr;

class ProfileAnalyzerService
{
    public function analyze(Profile $profile, array $target = []): Analysis
    {
        $cfg = config('analyzer');
        $weights = $cfg['weights'];
        $ideal = $cfg['ideal'];
        $coreByIndustry = $cfg['core_skills'][ $profile->industry ?? 'software' ] ?? [];
        $stopwords = array_merge($cfg['stopwords']['en'], $cfg['stopwords']['ar']);

        $skills = $profile->skills_json ?? [];
        $about  = (string) ($profile->about ?? '');
        $headline = (string) ($profile->headline ?? '');

        // 1) Subscores
        $profileQuality = 0;
        $hl = mb_strlen($headline);
        $profileQuality += ($hl >= $ideal['headline_min'] && $hl <= $ideal['headline_max']) ? 6 : 3;
        $al = mb_strlen($about);
        $profileQuality += ($al >= $ideal['about_min'] && $al <= $ideal['about_max']) ? 6 : 3;
        $hasCustomUrl = 1; // placeholder if you store it later
        $profileQuality += $hasCustomUrl ? 2 : 0;
        $profileQuality = min(20, $profileQuality); // normalize to 20

        $contentQuality = 0;
        $skillsCount = is_array($skills) ? count($skills) : 0;
        $contentQuality += ($skillsCount >= $ideal['skills_min']) ? 8 : 4;
        // experience bullets score
        $xpScore = 0;
        foreach($profile->experiences as $xp){
            $b = $xp->bullets_json ?? [];
            if(is_array($b) && count($b) >= 3) $xpScore += 2;
            foreach($b as $line){
                if(preg_match('/\b(\d+%|\d+\s*(x|k|\+)?|increase|decrease|improve|رفع|خفض|٪)\b/iu', $line)){
                    $xpScore += 1; // KPI presence
                }
            }
        }
        $contentQuality += min(8, $xpScore);
        $contentQuality = min(20, $contentQuality);

        $activity = 0;
        $recentWeeks = 8;
        $since = now()->subWeeks($recentWeeks);
        $posts = $profile->posts()->where('posted_at','>=',$since)->get();
        $perWeek = $posts->count() / max(1,$recentWeeks);
        if($perWeek >= $ideal['posts_per_week_min']) $activity += 10;
        elseif($perWeek >= 1) $activity += 5;
        // engagement vs followers
        $eng = 0;
        foreach($posts as $p){ $eng += ($p->likes + $p->comments*2 + $p->shares*3); }
        $followers = max(1, (int) $profile->followers);
        $engRate = $eng / $followers;
        if($engRate > 0.05) $activity += 8;
        elseif($engRate > 0.02) $activity += 5;
        elseif($engRate > 0.01) $activity += 2;
        $activity = min(20, $activity);

        $network = 0;
        $connections = (int) $profile->connections;
        if($connections >= 500) $network += 6;
        elseif($connections >= 200) $network += 3;
        if($followers >= 5000) $network += 6;
        elseif($followers >= 1000) $network += 3;
        $recr = (int) $profile->recommendations_received;
        $regv = (int) $profile->recommendations_given;
        $network += ($recr >= $ideal['recommendations_received_min']) ? 2 : 0;
        $network += ($regv >= $ideal['recommendations_given_min']) ? 1 : 0;
        $network = min(15, $network);

        $seo = 0;
        $matcher = new SeoMatcher();
        $targetText = trim(($target['job_title'] ?? '').' '.implode(' ', $target['keywords'] ?? []));
        $sim = $matcher->cosineSimilarity($targetText, $headline.' '.$about.' '.implode(' ', $skills), $stopwords);
        $seo += (int) round($sim * 15); // up to 15
        // core skills bonus
        $coreSkills = array_intersect($skills, $coreByIndustry);
        $seo += min(count($coreSkills), $ideal['core_skills_bonus_max']);
        $seo = min(15, $seo);

        $trust = 0;
        $certs = $this->safeCount($profile->certifications ?? []);
        $trust += min(5, $certs);
        $trust += min(5, $recr);
        $trust = min(10, $trust);

        // Weighted overall
        $overall = round(
            $profileQuality * $weights['profile_quality'] +
            $contentQuality  * $weights['content_quality'] +
            $activity        * $weights['activity'] +
            $network         * $weights['network'] +
            $seo             * $weights['seo'] +
            $trust           * $weights['trust']
        );

        // Keywords frequency (for bar chart)
        $kwCounts = $this->topKeywords($headline.' '.$about.' '.implode(' ', $skills), $stopwords);

        // Recommendations (Impact × Effort rough heuristic)
        $recs = $this->buildRecommendations($profile, $ideal, $sim, $skillsCount, $perWeek, $recr);

        $analysis = Analysis::create([
            'profile_id' => $profile->id,
            'overall' => $overall,
            'breakdown_json' => [
                'profile_quality' => $profileQuality,
                'content_quality' => $contentQuality,
                'activity'        => $activity,
                'network'         => $network,
                'seo'             => $seo,
                'trust'           => $trust,
                'sim'             => $sim,
                'per_week'        => $perWeek,
                'eng_rate'        => $engRate,
            ],
            'keywords_json' => $kwCounts,
        ]);

        foreach($recs as $r){
            RecommendationItem::create([
                'analysis_id' => $analysis->id,
                'title' => $r['title'],
                'impact' => $r['impact'],
                'effort' => $r['effort'],
                'text' => $r['text'],
            ]);
        }

        return $analysis;
    }

    private function topKeywords(string $text, array $stopwords): array
    {
        $t = mb_strtolower($text,'UTF-8');
        $t = preg_replace('/[\p{P}\p{S}\d]+/u',' ',$t);
        $parts = preg_split('/\s+/u', trim($t)) ?: [];
        $stop = array_fill_keys($stopwords, true);
        $counts = [];
        foreach($parts as $w){
            if($w==='' || isset($stop[$w])) continue;
            $counts[$w] = ($counts[$w] ?? 0) + 1;
        }
        arsort($counts);
        return array_slice($counts, 0, 15, true);
    }

    private function buildRecommendations(Profile $p, array $ideal, float $sim, int $skillsCount, float $perWeek, int $recr): array
    {
        $items = [];
        if($sim < 0.45){
            $items[] = [
                'title' => 'ملاءمة أعلى مع الهدف الوظيفي',
                'impact' => 5, 'effort'=> 2,
                'text' => 'أعد صياغة العنوان والنبذة لدمج 3–5 كلمات مفتاحية مطابقة للوظيفة المستهدفة.'
            ];
        }
        if($skillsCount < $ideal['skills_min']){
            $items[] = [
                'title' => 'تعزيز قسم المهارات',
                'impact' => 4, 'effort'=> 2,
                'text' => 'أضف مهارات أساسية للصناعة مع ترتيبها، واستهدف توثيقها (endorsements).'
            ];
        }
        if($perWeek < $ideal['posts_per_week_min']):
            $items[] = [
                'title' => 'زيادة وتيرة النشر',
                'impact' => 4, 'effort'=> 3,
                'text' => 'انشر مرتين أسبوعيًا على الأقل مع تنويع الصيغ (كاروسيل/فيديو/نص قصير).'
            ];
        endif;
        if($recr < $ideal['recommendations_received_min']){
            $items[] = [
                'title' => 'الحصول على توصيات',
                'impact' => 3, 'effort'=> 2,
                'text' => 'اطلب توصيات من مدراء/عملاء وتبادل التوصيات لتحسين المصداقية.'
            ];
        }
        // sort by impact desc, effort asc
        usort($items, function($a,$b){
            if($a['impact']===$b['impact']) return $a['effort'] <=> $b['effort'];
            return $b['impact'] <=> $a['impact'];
        });
        return $items;
    }

    private function safeCount($v): int
    {
        if(is_array($v)) return count($v);
        return 0;
    }
}
