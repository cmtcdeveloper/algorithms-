<?php

namespace App\Services;

use Carbon\Carbon;

class KpiCalculator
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
     * Calculate all KPIs and return them as an array
     */
    public function calculateAll(): array
    {
        return [
            'completeness' => $this->calculateCompleteness(),
            'seo' => $this->calculateSeo(),
            'skills' => $this->calculateSkills(),
            'activity' => $this->calculateActivity(),
            'engagement' => $this->calculateEngagement(),
            'network' => $this->calculateNetwork(),
            'consistency' => $this->calculateConsistency(),
        ];
    }

    /**
     * 1) Completeness (0..100)
     * Each boolean field counts equally
     */
    public function calculateCompleteness(): int
    {
        $fields = [
            'name' => !empty($this->profileData['name']),
            'headline' => !empty($this->profileData['headline']),
            'about' => !empty($this->profileData['about']),
            'location' => !empty($this->profileData['location']),
            'industry' => !empty($this->profileData['industry']),
            'skills' => !empty($this->profileData['skills']),
            'experiences' => !empty($this->profileData['experiences']),
            'languages' => !empty($this->profileData['languages']),
            'linkedin_url' => true, // Assume present if we have the profile
        ];

        // Bonus for recommendations
        $recommendations = $this->profileData['recommendations']['received'] ?? 0;
        if ($recommendations > 0) {
            $fields['recommendations'] = true;
        }

        $totalSlots = count($fields);
        $covered = array_sum($fields);

        return (int) round(100 * $covered / $totalSlots);
    }

    /**
     * 2) SEO (0..100)
     * Based on keyword coverage and density
     */
    public function calculateSeo(): int
    {
        if (empty($this->targetKeywords)) {
            return 0;
        }

        // Count keyword occurrences in text tokens
        $keywordCounts = [];
        foreach ($this->targetKeywords as $keyword) {
            $keywordLower = mb_strtolower($keyword);
            $count = 0;
            foreach ($this->textTokens as $token) {
                if (strpos($token, $keywordLower) !== false || strpos($keywordLower, $token) !== false) {
                    $count++;
                }
            }
            if ($count > 0) {
                $keywordCounts[$keyword] = $count;
            }
        }

        $targetCount = count($this->targetKeywords);
        $covered = count($keywordCounts);
        $totalKeywordHits = array_sum($keywordCounts);

        // Coverage score (70% of total)
        $coverageScore = ($covered / max(1, $targetCount)) * 70;

        // Density score (30% of total)
        $densityScore = min(30, ($totalKeywordHits / 30) * 30);

        return (int) round($coverageScore + $densityScore);
    }

    /**
     * 3) Skills (0..100)
     * Based on intersection with target keywords
     */
    public function calculateSkills(): int
    {
        if (empty($this->targetKeywords)) {
            return 0;
        }

        $profileSkills = array_map('mb_strtolower', $this->profileData['skills'] ?? []);
        $targetSkills = array_map('mb_strtolower', $this->targetKeywords);

        $present = [];
        foreach ($targetSkills as $targetSkill) {
            foreach ($profileSkills as $profileSkill) {
                if (strpos($profileSkill, $targetSkill) !== false || strpos($targetSkill, $profileSkill) !== false) {
                    $present[] = $targetSkill;
                    break;
                }
            }
        }

        $presentCount = count($present);
        $targetCount = count($targetSkills);

        return (int) round(100 * $presentCount / max(1, $targetCount));
    }

    /**
     * 4) Activity (0..100)
     * Based on posting frequency over last 12-26 weeks
     */
    public function calculateActivity(): int
    {
        $posts = $this->profileData['posts'] ?? [];
        if (empty($posts)) {
            return 0;
        }

        // Filter posts from last 26 weeks
        $cutoffDate = Carbon::now()->subWeeks(26);
        $recentPosts = array_filter($posts, function($post) use ($cutoffDate) {
            if (empty($post['posted_at'])) {
                return false;
            }
            try {
                $postDate = Carbon::parse($post['posted_at']);
                return $postDate->gte($cutoffDate);
            } catch (\Exception $e) {
                return false;
            }
        });

        $weeks = 26;
        $postCount = count($recentPosts);
        $avgPostsPerWeek = $postCount / $weeks;

        // Assume 3 posts/week is excellent
        $activity = min(100, ($avgPostsPerWeek / 3) * 100);

        return (int) round($activity);
    }

    /**
     * 5) Engagement (0..100)
     * Based on likes, comments, shares normalized by audience size
     */
    public function calculateEngagement(): int
    {
        $posts = $this->profileData['posts'] ?? [];
        if (empty($posts)) {
            return 0;
        }

        $totalEngagement = 0;
        $postCount = 0;

        foreach ($posts as $post) {
            $likes = (int) ($post['likes'] ?? 0);
            $comments = (int) ($post['comments'] ?? 0);
            $shares = (int) ($post['shares'] ?? 0);

            // Weighted engagement score
            $score = $likes + (2 * $comments) + (3 * $shares);
            $totalEngagement += $score;
            $postCount++;
        }

        if ($postCount === 0) {
            return 0;
        }

        $avgEngagement = $totalEngagement / $postCount;
        $followers = max(1, $this->profileData['followers'] ?? 0);
        $connections = max(1, $this->profileData['connections'] ?? 0);
        $audience = $followers + $connections;

        $engagementRate = 100 * ($avgEngagement / $audience);

        return (int) min(100, round($engagementRate));
    }

    /**
     * 6) Network (0..100)
     * Based on followers and connections
     */
    public function calculateNetwork(): int
    {
        $followers = (int) ($this->profileData['followers'] ?? 0);
        $connections = (int) ($this->profileData['connections'] ?? 0);

        $total = $followers + $connections;
        
        // Scale: 2000 total connections = 100%
        $network = min(100, ($total / 2000) * 100);

        return (int) round($network);
    }

    /**
     * 7) Consistency (0..100)
     * Check presence of target keywords across multiple sections
     */
    public function calculateConsistency(): int
    {
        if (empty($this->targetKeywords)) {
            return 0;
        }

        $sections = [
            'headline' => $this->profileData['headline'] ?? '',
            'about' => $this->profileData['about'] ?? '',
            'experiences' => $this->getExperienceText(),
        ];

        $sectionsCovered = 0;
        $totalSections = count($sections);

        foreach ($sections as $sectionName => $sectionText) {
            $sectionTextLower = mb_strtolower($sectionText);
            $keywordsFound = 0;

            foreach ($this->targetKeywords as $keyword) {
                $keywordLower = mb_strtolower($keyword);
                if (strpos($sectionTextLower, $keywordLower) !== false) {
                    $keywordsFound++;
                }
            }

            // If at least 30% of target keywords appear in this section
            $keywordThreshold = count($this->targetKeywords) * 0.3;
            if ($keywordsFound >= $keywordThreshold) {
                $sectionsCovered++;
            }
        }

        return (int) round(($sectionsCovered / $totalSections) * 100);
    }

    /**
     * Get combined text from all experiences
     */
    private function getExperienceText(): string
    {
        $texts = [];
        foreach ($this->profileData['experiences'] ?? [] as $exp) {
            $texts[] = $exp['title'] ?? '';
            $texts[] = $exp['company'] ?? '';
            $texts = array_merge($texts, $exp['bullets'] ?? []);
        }
        return implode(' ', $texts);
    }

    /**
     * Calculate overall score using weighted average
     */
    public function calculateOverall(array $kpis): int
    {
        $weights = [
            'completeness' => 0.20,
            'seo' => 0.20,
            'skills' => 0.15,
            'activity' => 0.15,
            'engagement' => 0.15,
            'network' => 0.10,
            'consistency' => 0.05,
        ];

        $overall = 0;
        foreach ($weights as $kpi => $weight) {
            $overall += ($kpis[$kpi] ?? 0) * $weight;
        }

        return (int) round($overall);
    }
}
