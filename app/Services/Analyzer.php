<?php

namespace App\Services;

class Analyzer
{
    private ProfileNormalizer $normalizer;
    private KpiCalculator $kpiCalculator;
    private AnalyticsBuilder $analyticsBuilder;
    private RecommendationsEngine $recommendationsEngine;
    
    private array $profileData;
    private array $targetKeywords;
    private array $textTokens;

    public function __construct()
    {
        $this->normalizer = new ProfileNormalizer();
    }

    /**
     * Create analyzer instance from profile array
     */
    public static function fromArray(array $profileData): self
    {
        $analyzer = new self();
        $analyzer->profileData = $analyzer->normalizer->normalize($profileData);
        $analyzer->targetKeywords = $analyzer->extractTargetKeywords();
        $analyzer->textTokens = $analyzer->normalizer->extractTextTokens($analyzer->profileData);
        
        return $analyzer;
    }

    /**
     * Build complete view model with all analytics
     */
    public function build(): array
    {
        // Initialize calculators
        $this->kpiCalculator = new KpiCalculator($this->profileData, $this->targetKeywords, $this->textTokens);
        $this->analyticsBuilder = new AnalyticsBuilder($this->profileData, $this->targetKeywords, $this->textTokens);

        // Calculate KPIs
        $kpis = $this->kpiCalculator->calculateAll();
        $overallScore = $this->kpiCalculator->calculateOverall($kpis);
        $kpis['overall'] = $overallScore;

        // Build analytics
        $analytics = $this->analyticsBuilder->buildAll();

        // Generate recommendations
        $this->recommendationsEngine = new RecommendationsEngine($this->profileData, $kpis, $analytics, $this->targetKeywords);
        $recommendations = $this->recommendationsEngine->generateRecommendations();

        // Build complete view model
        return [
            'overall_score' => $overallScore,
            'kpis' => $kpis,
            'analytics' => $analytics,
            'recommendations' => $recommendations,
        ];
    }

    /**
     * Extract target keywords from profile data
     */
    private function extractTargetKeywords(): array
    {
        $target = $this->profileData['target'] ?? [];
        $keywords = $target['keywords'] ?? [];
        
        // If no target keywords provided, infer from skills (top 10)
        if (empty($keywords)) {
            $skills = $this->profileData['skills'] ?? [];
            $keywords = array_slice($skills, 0, 10);
        }

        return $keywords;
    }

    /**
     * Get normalized profile data
     */
    public function getProfileData(): array
    {
        return $this->profileData;
    }

    /**
     * Get target keywords
     */
    public function getTargetKeywords(): array
    {
        return $this->targetKeywords;
    }

    /**
     * Get text tokens
     */
    public function getTextTokens(): array
    {
        return $this->textTokens;
    }
}
