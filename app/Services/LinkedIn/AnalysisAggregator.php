<?php

namespace App\Services\LinkedIn;

use App\Models\Analysis;
use Illuminate\Support\Facades\Cache;

class AnalysisAggregator
{
    public static function build(Analysis $analysis): array
    {
        $cacheKey = "analysis_vm_{$analysis->id}";
        
        return Cache::remember($cacheKey, 600, function () use ($analysis) {
            $profile = $analysis->profile;
            $breakdown = $analysis->breakdown_json ?? [];
            $keywords = $analysis->keywords_json ?? [];
            
            // Calculate KPI scores
            $seoScore = self::calculateSeoScore($profile, $keywords);
            $completenessScore = self::calculateCompletenessScore($profile);
            $skillsScore = self::calculateSkillsScore($profile, $breakdown);
            $activityScore = self::calculateActivityScore($breakdown);
            $engagementScore = self::calculateEngagementScore($breakdown);
            $networkScore = self::calculateNetworkScore($profile);
            $consistencyScore = self::calculateConsistencyScore($breakdown);
            
            // Calculate overall score
            $overallScore = self::calculateOverallScore([
                'seo' => $seoScore,
                'completeness' => $completenessScore,
                'skills' => $skillsScore,
                'activity' => $activityScore,
                'engagement' => $engagementScore,
                'network' => $networkScore,
                'consistency' => $consistencyScore
            ]);
            
            // Prepare analytics data
            $analytics = self::prepareAnalytics($profile, $breakdown, $keywords);
            
            // Prepare recommendations
            $recommendations = self::prepareRecommendations($analysis);
            
            return [
                'overall_score' => $overallScore,
                'kpis' => [
                    'overall' => $overallScore,
                    'seo' => $seoScore,
                    'completeness' => $completenessScore,
                    'skills' => $skillsScore,
                    'activity' => $activityScore,
                    'engagement' => $engagementScore,
                    'network' => $networkScore,
                    'consistency' => $consistencyScore
                ],
                'analytics' => $analytics,
                'recommendations' => $recommendations,
                'profile_summary' => [
                    'name' => $profile->name,
                    'headline' => $profile->headline,
                    'location' => $profile->location,
                    'industry' => $profile->industry,
                    'about' => $profile->about,
                    'followers' => $profile->followers,
                    'connections' => $profile->connections
                ]
            ];
        });
    }
    
    private static function calculateSeoScore($profile, $keywords): float
    {
        $score = 0;
        $maxScore = 100;
        
        // Check headline for keywords
        if (!empty($profile->headline)) {
            $headlineKeywords = array_keys($keywords);
            $headlineScore = 0;
            foreach ($headlineKeywords as $keyword) {
                if (stripos($profile->headline, $keyword) !== false) {
                    $headlineScore += 20;
                }
            }
            $score += min($headlineScore, 40);
        }
        
        // Check about section for keywords
        if (!empty($profile->about)) {
            $aboutKeywords = array_keys($keywords);
            $aboutScore = 0;
            foreach ($aboutKeywords as $keyword) {
                if (stripos($profile->about, $keyword) !== false) {
                    $aboutScore += 15;
                }
            }
            $score += min($aboutScore, 30);
        }
        
        // Skills count bonus
        $skillsCount = count($profile->skills_json ?? []);
        $skillsBonus = min($skillsCount * 2, 20);
        $score += $skillsBonus;
        
        // Languages bonus
        $languagesCount = count($profile->languages_json ?? []);
        $languagesBonus = min($languagesCount * 5, 10);
        $score += $languagesBonus;
        
        return min($score, $maxScore);
    }
    
    private static function calculateCompletenessScore($profile): float
    {
        $score = 0;
        $maxScore = 100;
        
        // Photo (placeholder - would need actual photo field)
        $score += 10;
        
        // Headline
        if (!empty($profile->headline)) {
            $score += 15;
        }
        
        // About section
        if (!empty($profile->about)) {
            $score += 20;
        }
        
        // Experiences (minimum 2)
        $experiencesCount = $profile->experiences()->count();
        $experiencesScore = min($experiencesCount * 10, 20);
        $score += $experiencesScore;
        
        // Skills (minimum 8)
        $skillsCount = count($profile->skills_json ?? []);
        $skillsScore = min($skillsCount * 2, 20);
        $score += $skillsScore;
        
        // Languages
        $languagesCount = count($profile->languages_json ?? []);
        $languagesScore = min($languagesCount * 5, 15);
        $score += $languagesScore;
        
        return min($score, $maxScore);
    }
    
    private static function calculateSkillsScore($profile, $breakdown): float
    {
        // Use similarity score from breakdown if available
        if (isset($breakdown['sim'])) {
            return $breakdown['sim'] * 100;
        }
        
        // Fallback calculation
        $targetSkills = ['Laravel', 'PHP', 'MySQL', 'JavaScript', 'React', 'Vue', 'Node.js'];
        $profileSkills = array_map('strtolower', $profile->skills_json ?? []);
        $matchedSkills = 0;
        
        foreach ($targetSkills as $targetSkill) {
            if (in_array(strtolower($targetSkill), $profileSkills)) {
                $matchedSkills++;
            }
        }
        
        return ($matchedSkills / count($targetSkills)) * 100;
    }
    
    private static function calculateActivityScore($breakdown): float
    {
        $postsLast90Days = $breakdown['posts_last_90_days'] ?? 0;
        return min(($postsLast90Days / 30) * 100, 100);
    }
    
    private static function calculateEngagementScore($breakdown): float
    {
        $engagementRate = $breakdown['eng_rate'] ?? 0;
        return min(($engagementRate / 10) * 100, 100);
    }
    
    private static function calculateNetworkScore($profile): float
    {
        $connections = $profile->connections ?? 0;
        $followers = $profile->followers ?? 0;
        $total = $connections + $followers;
        return min(($total / 5000) * 100, 100);
    }
    
    private static function calculateConsistencyScore($breakdown): float
    {
        // Placeholder - would need actual posting data
        // For now, use a base score based on activity
        $postsPerWeek = $breakdown['per_week'] ?? 0;
        if ($postsPerWeek >= 3) return 100;
        if ($postsPerWeek >= 2) return 75;
        if ($postsPerWeek >= 1) return 50;
        return 25;
    }
    
    private static function calculateOverallScore(array $scores): float
    {
        return round(
            $scores['seo'] * 0.20 +
            $scores['completeness'] * 0.15 +
            $scores['skills'] * 0.15 +
            $scores['activity'] * 0.15 +
            $scores['engagement'] * 0.20 +
            $scores['network'] * 0.10 +
            $scores['consistency'] * 0.05,
            1
        );
    }
    
    private static function prepareAnalytics($profile, $breakdown, $keywords): array
    {
        // Top keywords
        $topKeywords = array_slice($keywords, 0, 10, true);
        
        // Weekly posting trend (12 weeks)
        $weeklyTrend = [];
        $postsPerWeek = $breakdown['per_week'] ?? 0;
        for ($i = 11; $i >= 0; $i--) {
            $weeklyTrend[] = [
                'week' => $i,
                'posts' => round($postsPerWeek + (rand(-2, 2) * 0.5), 1)
            ];
        }
        
        // Engagement by content type (placeholder)
        $engagementByType = [
            'مقالات' => $breakdown['eng_rate'] ?? 0,
            'منشورات' => ($breakdown['eng_rate'] ?? 0) * 0.8,
            'فيديو' => ($breakdown['eng_rate'] ?? 0) * 1.2,
            'صور' => ($breakdown['eng_rate'] ?? 0) * 0.9
        ];
        
        // Keyword coverage
        $keywordCoverage = [
            'covered' => count(array_filter($keywords, fn($v) => $v > 0)),
            'missing' => count(array_filter($keywords, fn($v) => $v == 0))
        ];
        
        // Skills comparison
        $targetSkills = ['Laravel', 'PHP', 'MySQL', 'JavaScript', 'React', 'Vue', 'Node.js', 'Git'];
        $profileSkills = $profile->skills_json ?? [];
        $presentSkills = array_intersect($targetSkills, $profileSkills);
        $missingSkills = array_diff($targetSkills, $profileSkills);
        
        // Activity heatmap (placeholder)
        $activityHeatmap = [];
        for ($day = 0; $day < 7; $day++) {
            for ($hour = 0; $hour < 24; $hour++) {
                $activityHeatmap[$day][$hour] = rand(0, 10);
            }
        }
        
        // Followers growth projection
        $currentFollowers = $profile->followers ?? 0;
        $growthProjection = [];
        for ($month = 0; $month <= 12; $month++) {
            $growthProjection[] = [
                'month' => $month,
                'followers' => round($currentFollowers * (1 + ($month * 0.05)))
            ];
        }
        
        // Posting frequency vs engagement scatter
        $scatterData = [];
        for ($i = 0; $i < 20; $i++) {
            $scatterData[] = [
                'frequency' => rand(1, 10),
                'engagement' => rand(1, 15)
            ];
        }
        
        return [
            'top_keywords' => $topKeywords,
            'weekly_trend' => $weeklyTrend,
            'engagement_by_type' => $engagementByType,
            'keyword_coverage' => $keywordCoverage,
            'skills_comparison' => [
                'present' => array_values($presentSkills),
                'missing' => array_values($missingSkills)
            ],
            'activity_heatmap' => $activityHeatmap,
            'followers_growth' => $growthProjection,
            'scatter_data' => $scatterData
        ];
    }
    
    private static function prepareRecommendations($analysis): array
    {
        $recommendations = [];
        
        foreach ($analysis->items as $item) {
            $recommendations[] = [
                'title' => $item->title,
                'text' => $item->text,
                'impact' => $item->impact,
                'effort' => $item->effort,
                'priority' => $item->impact * $item->effort
            ];
        }
        
        // Sort by priority
        usort($recommendations, fn($a, $b) => $b['priority'] <=> $a['priority']);
        
        return array_slice($recommendations, 0, 10);
    }
}

