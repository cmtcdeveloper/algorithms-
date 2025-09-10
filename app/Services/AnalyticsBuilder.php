<?php

namespace App\Services;

use Carbon\Carbon;

class AnalyticsBuilder
{
    private array $profileData;
    private array $targetKeywords;
    private array $textTokens;

    public function __construct(array $profileData, array $targetKeywords, array $textTokens)
    {
        $this->profileData = $profileData;
        $this->targetKeywords = $targetKeywords;
        $this->textTokens = $textTokens;
    }

    /**
     * Build all analytics data for charts
     */
    public function buildAll(): array
    {
        return [
            'top_keywords' => $this->buildTopKeywords(),
            'weekly_trend' => $this->buildWeeklyTrend(),
            'engagement_by_type' => $this->buildEngagementByType(),
            'keyword_coverage' => $this->buildKeywordCoverage(),
            'skills_comparison' => $this->buildSkillsComparison(),
            'followers_growth' => $this->buildFollowersGrowth(),
            'scatter_data' => $this->buildScatterData(),
            'activity_heatmap' => $this->buildActivityHeatmap(),
        ];
    }

    /**
     * Build top keywords with counts (limit to top 12)
     */
    public function buildTopKeywords(): array
    {
        $keywordCounts = [];
        
        foreach ($this->textTokens as $token) {
            $keywordCounts[$token] = ($keywordCounts[$token] ?? 0) + 1;
        }

        arsort($keywordCounts);
        return array_slice($keywordCounts, 0, 12, true);
    }

    /**
     * Build weekly posting trend for last 12-26 weeks
     */
    public function buildWeeklyTrend(): array
    {
        $posts = $this->profileData['posts'] ?? [];
        if (empty($posts)) {
            return [];
        }

        // Group posts by ISO week
        $weeklyData = [];
        $weeks = 26; // Last 26 weeks

        for ($i = $weeks - 1; $i >= 0; $i--) {
            $weekStart = Carbon::now()->subWeeks($i)->startOfWeek();
            $weekEnd = $weekStart->copy()->endOfWeek();
            $weekNumber = $weekStart->week;

            $weeklyData[$weekNumber] = [
                'week' => $weekNumber,
                'posts' => 0,
            ];
        }

        // Count posts per week
        foreach ($posts as $post) {
            if (empty($post['posted_at'])) {
                continue;
            }

            try {
                $postDate = Carbon::parse($post['posted_at']);
                $weekNumber = $postDate->week;
                
                if (isset($weeklyData[$weekNumber])) {
                    $weeklyData[$weekNumber]['posts']++;
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        return array_values($weeklyData);
    }

    /**
     * Build engagement rates by content type
     */
    public function buildEngagementByType(): array
    {
        $posts = $this->profileData['posts'] ?? [];
        if (empty($posts)) {
            return [
                'text' => 0,
                'image' => 0,
                'video' => 0,
                'article' => 0,
            ];
        }

        $typeEngagement = [
            'text' => ['total' => 0, 'count' => 0],
            'image' => ['total' => 0, 'count' => 0],
            'video' => ['total' => 0, 'count' => 0],
            'article' => ['total' => 0, 'count' => 0],
        ];

        foreach ($posts as $post) {
            $type = $post['type'] ?? 'text';
            $likes = (int) ($post['likes'] ?? 0);
            $comments = (int) ($post['comments'] ?? 0);
            $shares = (int) ($post['shares'] ?? 0);

            $engagement = $likes + (2 * $comments) + (3 * $shares);

            if (isset($typeEngagement[$type])) {
                $typeEngagement[$type]['total'] += $engagement;
                $typeEngagement[$type]['count']++;
            } else {
                // Default to text if type is unknown
                $typeEngagement['text']['total'] += $engagement;
                $typeEngagement['text']['count']++;
            }
        }

        $result = [];
        foreach ($typeEngagement as $type => $data) {
            $result[$type] = $data['count'] > 0 ? round($data['total'] / $data['count'], 2) : 0;
        }

        return $result;
    }

    /**
     * Build keyword coverage data
     */
    public function buildKeywordCoverage(): array
    {
        if (empty($this->targetKeywords)) {
            return ['covered' => 0, 'missing' => 0];
        }

        $covered = 0;
        $profileSkills = array_map('mb_strtolower', $this->profileData['skills'] ?? []);
        $profileText = mb_strtolower(implode(' ', $this->textTokens));

        foreach ($this->targetKeywords as $keyword) {
            $keywordLower = mb_strtolower($keyword);
            
            // Check if keyword appears in skills or text
            $found = false;
            foreach ($profileSkills as $skill) {
                if (strpos($skill, $keywordLower) !== false || strpos($keywordLower, $skill) !== false) {
                    $found = true;
                    break;
                }
            }
            
            if (!$found && strpos($profileText, $keywordLower) !== false) {
                $found = true;
            }

            if ($found) {
                $covered++;
            }
        }

        return [
            'covered' => $covered,
            'missing' => count($this->targetKeywords) - $covered,
        ];
    }

    /**
     * Build skills comparison (present vs missing)
     */
    public function buildSkillsComparison(): array
    {
        if (empty($this->targetKeywords)) {
            return ['present' => [], 'missing' => []];
        }

        $present = [];
        $missing = [];
        $profileSkills = array_map('mb_strtolower', $this->profileData['skills'] ?? []);

        foreach ($this->targetKeywords as $keyword) {
            $keywordLower = mb_strtolower($keyword);
            $found = false;

            foreach ($profileSkills as $skill) {
                if (strpos($skill, $keywordLower) !== false || strpos($keywordLower, $skill) !== false) {
                    $found = true;
                    break;
                }
            }

            if ($found) {
                $present[] = $keyword;
            } else {
                $missing[] = $keyword;
            }
        }

        return [
            'present' => $present,
            'missing' => $missing,
        ];
    }

    /**
     * Build followers growth data (estimated if not available)
     */
    public function buildFollowersGrowth(): array
    {
        $followers = (int) ($this->profileData['followers'] ?? 0);
        $growth = [];

        // If we have monthly data, use it; otherwise estimate
        $posts = $this->profileData['posts'] ?? [];
        $hasMonthlyData = false;

        // Check if we have monthly post data to estimate growth
        foreach ($posts as $post) {
            if (!empty($post['posted_at'])) {
                try {
                    $postDate = Carbon::parse($post['posted_at']);
                    if ($postDate->format('Y-m-d') !== $postDate->format('Y-m-01')) {
                        $hasMonthlyData = true;
                        break;
                    }
                } catch (\Exception $e) {
                    continue;
                }
            }
        }

        if ($hasMonthlyData && $followers > 0) {
            // Estimate growth based on activity
            $baseFollowers = max(1, $followers * 0.7); // Start at 70% of current
            $growthRate = 0.02; // 2% monthly growth

            for ($i = 11; $i >= 0; $i--) {
                $monthFollowers = (int) round($baseFollowers * pow(1 + $growthRate, 11 - $i));
                $growth[] = [
                    'month' => 12 - $i,
                    'followers' => $monthFollowers,
                ];
            }
        } else {
            // Flat line if no data
            for ($i = 1; $i <= 12; $i++) {
                $growth[] = [
                    'month' => $i,
                    'followers' => $followers,
                ];
            }
        }

        return $growth;
    }

    /**
     * Build scatter data (posting frequency vs engagement)
     */
    public function buildScatterData(): array
    {
        $posts = $this->profileData['posts'] ?? [];
        if (empty($posts)) {
            return [];
        }

        // Group posts by week and calculate engagement
        $weeklyData = [];
        $weeks = 26;

        for ($i = $weeks - 1; $i >= 0; $i--) {
            $weekStart = Carbon::now()->subWeeks($i)->startOfWeek();
            $weekNumber = $weekStart->week;
            $weeklyData[$weekNumber] = [
                'posts' => 0,
                'engagement' => 0,
            ];
        }

        foreach ($posts as $post) {
            if (empty($post['posted_at'])) {
                continue;
            }

            try {
                $postDate = Carbon::parse($post['posted_at']);
                $weekNumber = $postDate->week;
                
                if (isset($weeklyData[$weekNumber])) {
                    $weeklyData[$weekNumber]['posts']++;
                    
                    $likes = (int) ($post['likes'] ?? 0);
                    $comments = (int) ($post['comments'] ?? 0);
                    $shares = (int) ($post['shares'] ?? 0);
                    $engagement = $likes + (2 * $comments) + (3 * $shares);
                    
                    $weeklyData[$weekNumber]['engagement'] += $engagement;
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        $scatterData = [];
        foreach ($weeklyData as $weekData) {
            if ($weekData['posts'] > 0) {
                $avgEngagement = $weekData['engagement'] / $weekData['posts'];
                $scatterData[] = [
                    'frequency' => $weekData['posts'],
                    'engagement' => round($avgEngagement, 2),
                ];
            }
        }

        return $scatterData;
    }

    /**
     * Build activity heatmap (7 days × 24 hours)
     */
    public function buildActivityHeatmap(): array
    {
        $posts = $this->profileData['posts'] ?? [];
        $heatmap = array_fill(0, 7, array_fill(0, 24, 0));

        foreach ($posts as $post) {
            if (empty($post['posted_at'])) {
                continue;
            }

            try {
                $postDate = Carbon::parse($post['posted_at']);
                $dayOfWeek = $postDate->dayOfWeek; // 0 = Sunday, 6 = Saturday
                $hour = $postDate->hour;

                $heatmap[$dayOfWeek][$hour]++;
            } catch (\Exception $e) {
                // If we only have YYYY-MM format, put at day 1, hour 12
                if (preg_match('/^\d{4}-\d{2}$/', $post['posted_at'])) {
                    $heatmap[1][12]++; // Monday at noon
                }
            }
        }

        return $heatmap;
    }
}
