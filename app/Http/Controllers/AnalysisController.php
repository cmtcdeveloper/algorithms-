<?php

namespace App\Http\Controllers;

use App\Models\Analysis;
use App\Services\Analyzer;

class AnalysisController extends Controller
{
    public function show(Analysis $analysis)
    {
        $p  = $analysis->profile;
        $b  = $analysis->breakdown_json ?? [];
        $kw = $analysis->keywords_json ?? [];

        // Generate new VM structure using the new Analyzer service
        try {
            // Reconstruct profile data for the new analyzer
            $profileData = [
                'name' => $p->name,
                'headline' => $p->headline,
                'about' => $p->about,
                'location' => $p->location,
                'industry' => $p->industry,
                'followers' => $p->followers,
                'connections' => $p->connections,
                'skills' => $p->skills_json ?? [],
                'languages' => $p->languages_json ?? [],
                'recommendations' => [
                    'received' => $p->recommendations_received ?? 0,
                    'given' => $p->recommendations_given ?? 0,
                ],
                'experiences' => $p->experiences->map(function($exp) {
                    return [
                        'title' => $exp->title,
                        'company' => $exp->company,
                        'start' => $exp->start,
                        'end' => $exp->end,
                        'bullets' => $exp->bullets_json ?? [],
                    ];
                })->toArray(),
                'posts' => $p->posts->map(function($post) {
                    return [
                        'posted_at' => $post->posted_at,
                        'text' => $post->text,
                        'likes' => $post->likes,
                        'comments' => $post->comments,
                        'shares' => $post->shares,
                        'type' => 'text', // Default type
                    ];
                })->toArray(),
                'target' => [
                    'keywords' => [], // We'll infer from skills if needed
                ],
            ];

            // Use new Analyzer to generate proper VM structure
            $vm = app(Analyzer::class)->fromArray($profileData)->build();

        } catch (\Exception $e) {
            // Fallback to old structure if new analyzer fails
            $vm = [
                'overall_score'   => (int) $analysis->overall,
                'kpis' => [
                    'overall'      => (int) $analysis->overall,
                    'seo'          => (int) ($b['seo'] ?? 0),
                    'completeness' => (int) ($b['profile_quality'] ?? 0),
                    'skills'       => (int) ($b['content_quality'] ?? 0),
                    'activity'     => (int) ($b['activity'] ?? 0),
                    'engagement'   => (int) ($b['trust'] ?? 0),
                    'network'      => (int) ($b['network'] ?? 0),
                    'consistency'  => 0,
                ],
                'analytics' => [
                    'top_keywords'        => $kw,
                    'weekly_trend'        => [],
                    'engagement_by_type'  => ['text' => 0, 'image' => 0, 'video' => 0, 'article' => 0],
                    'keyword_coverage'    => ['covered' => 0, 'missing' => 0],
                    'skills_comparison'   => ['present' => [], 'missing' => []],
                    'followers_growth'    => [],
                    'scatter_data'        => [],
                    'activity_heatmap'    => array_fill(0, 7, array_fill(0, 24, 0)),
                ],
                'recommendations' => [],
            ];
        }

        return view('analyses.show', compact('analysis', 'p', 'b', 'kw', 'vm'));
    }
}
