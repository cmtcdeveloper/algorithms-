<?php

namespace App\Services;

class RecommendationsEngine
{
    private array $profileData;
    private array $kpis;
    private array $analytics;
    private array $targetKeywords;

    public function __construct(array $profileData, array $kpis, array $analytics, array $targetKeywords)
    {
        $this->profileData = $profileData;
        $this->kpis = $kpis;
        $this->analytics = $analytics;
        $this->targetKeywords = $targetKeywords;
    }

    /**
     * Generate actionable recommendations based on analysis
     */
    public function generateRecommendations(): array
    {
        $recommendations = [];

        // SEO recommendations
        $recommendations = array_merge($recommendations, $this->generateSeoRecommendations());
        
        // Skills recommendations
        $recommendations = array_merge($recommendations, $this->generateSkillsRecommendations());
        
        // Activity recommendations
        $recommendations = array_merge($recommendations, $this->generateActivityRecommendations());
        
        // Network recommendations
        $recommendations = array_merge($recommendations, $this->generateNetworkRecommendations());
        
        // Completeness recommendations
        $recommendations = array_merge($recommendations, $this->generateCompletenessRecommendations());
        
        // Engagement recommendations
        $recommendations = array_merge($recommendations, $this->generateEngagementRecommendations());

        // Sort by priority (impact * 2 - effort)
        usort($recommendations, function($a, $b) {
            $priorityA = ($a['impact'] * 2) - $a['effort'];
            $priorityB = ($b['impact'] * 2) - $b['effort'];
            return $priorityB <=> $priorityA;
        });

        // Limit to 12 recommendations
        return array_slice($recommendations, 0, 12);
    }

    /**
     * Generate SEO-related recommendations
     */
    private function generateSeoRecommendations(): array
    {
        $recommendations = [];

        if ($this->kpis['seo'] < 70) {
            $missingKeywords = $this->analytics['skills_comparison']['missing'] ?? [];
            
            if (!empty($missingKeywords)) {
                $topMissing = array_slice($missingKeywords, 0, 3);
                $recommendations[] = [
                    'title' => 'تحسين الكلمات المفتاحية في العنوان',
                    'text' => 'أضف الكلمات المفتاحية التالية إلى عنوانك: ' . implode(', ', $topMissing) . '. هذا سيساعد في تحسين ظهورك في البحث.',
                    'impact' => 8,
                    'effort' => 2,
                    'priority' => 14, // impact * 2 - effort
                ];
            }

            $recommendations[] = [
                'title' => 'تحسين النبذة الشخصية',
                'text' => 'أعد كتابة النبذة الشخصية لتتضمن المزيد من الكلمات المفتاحية المستهدفة بشكل طبيعي.',
                'impact' => 7,
                'effort' => 3,
                'priority' => 11,
            ];
        }

        if ($this->kpis['seo'] < 50) {
            $recommendations[] = [
                'title' => 'إضافة كلمات مفتاحية في الخبرات',
                'text' => 'أضف الكلمات المفتاحية المستهدفة في وصف خبراتك العملية لتحسين التطابق مع الوظائف.',
                'impact' => 6,
                'effort' => 4,
                'priority' => 8,
            ];
        }

        return $recommendations;
    }

    /**
     * Generate skills-related recommendations
     */
    private function generateSkillsRecommendations(): array
    {
        $recommendations = [];

        if ($this->kpis['skills'] < 60) {
            $missingSkills = $this->analytics['skills_comparison']['missing'] ?? [];
            
            if (!empty($missingSkills)) {
                $topMissing = array_slice($missingSkills, 0, 5);
                $recommendations[] = [
                    'title' => 'إضافة المهارات المفقودة',
                    'text' => 'أضف هذه المهارات إلى ملفك الشخصي: ' . implode(', ', $topMissing) . '. رتبها حسب الأهمية.',
                    'impact' => 7,
                    'effort' => 2,
                    'priority' => 12,
                ];
            }
        }

        $skillsCount = count($this->profileData['skills'] ?? []);
        if ($skillsCount < 15) {
            $recommendations[] = [
                'title' => 'توسيع قائمة المهارات',
                'text' => 'أضف المزيد من المهارات التقنية واللينة. استهدف 15-20 مهارة على الأقل.',
                'impact' => 5,
                'effort' => 2,
                'priority' => 8,
            ];
        }

        return $recommendations;
    }

    /**
     * Generate activity-related recommendations
     */
    private function generateActivityRecommendations(): array
    {
        $recommendations = [];

        if ($this->kpis['activity'] < 60) {
            $recommendations[] = [
                'title' => 'زيادة وتيرة النشر',
                'text' => 'انشر 2-3 مرات أسبوعياً على الأقل. تنويع المحتوى بين النصوص والصور والفيديوهات.',
                'impact' => 6,
                'effort' => 4,
                'priority' => 8,
            ];
        }

        if ($this->kpis['activity'] < 30) {
            $recommendations[] = [
                'title' => 'إنشاء خطة محتوى منتظمة',
                'text' => 'ضع خطة أسبوعية للمحتوى. شارك نصائح مهنية، خبرات شخصية، ومقالات مفيدة.',
                'impact' => 7,
                'effort' => 5,
                'priority' => 9,
            ];
        }

        return $recommendations;
    }

    /**
     * Generate network-related recommendations
     */
    private function generateNetworkRecommendations(): array
    {
        $recommendations = [];

        if ($this->kpis['network'] < 60) {
            $followers = $this->profileData['followers'] ?? 0;
            $connections = $this->profileData['connections'] ?? 0;
            $total = $followers + $connections;

            if ($total < 1000) {
                $recommendations[] = [
                    'title' => 'توسيع الشبكة المهنية',
                    'text' => 'اربط مع 500+ محترف في مجالك. ابحث عن زملاء عمل سابقين ومدراء وشركاء في الصناعة.',
                    'impact' => 6,
                    'effort' => 3,
                    'priority' => 9,
                ];
            }
        }

        $recommendationsReceived = $this->profileData['recommendations']['received'] ?? 0;
        if ($recommendationsReceived < 2) {
            $recommendations[] = [
                'title' => 'الحصول على توصيات مهنية',
                'text' => 'اطلب توصيات من مدراء أو زملاء عمل سابقين. التوصيات تحسن من مصداقيتك المهنية.',
                'impact' => 5,
                'effort' => 2,
                'priority' => 8,
            ];
        }

        return $recommendations;
    }

    /**
     * Generate completeness-related recommendations
     */
    private function generateCompletenessRecommendations(): array
    {
        $recommendations = [];

        if ($this->kpis['completeness'] < 80) {
            $missingFields = [];

            if (empty($this->profileData['about'])) {
                $missingFields[] = 'النبذة الشخصية';
            }
            if (empty($this->profileData['location'])) {
                $missingFields[] = 'الموقع';
            }
            if (empty($this->profileData['experiences'])) {
                $missingFields[] = 'الخبرات العملية';
            }
            if (empty($this->profileData['languages'])) {
                $missingFields[] = 'اللغات';
            }

            if (!empty($missingFields)) {
                $recommendations[] = [
                    'title' => 'إكمال المعلومات المفقودة',
                    'text' => 'أضف المعلومات التالية لملفك الشخصي: ' . implode(', ', $missingFields) . '.',
                    'impact' => 6,
                    'effort' => 3,
                    'priority' => 9,
                ];
            }
        }

        return $recommendations;
    }

    /**
     * Generate engagement-related recommendations
     */
    private function generateEngagementRecommendations(): array
    {
        $recommendations = [];

        if ($this->kpis['engagement'] < 50) {
            $recommendations[] = [
                'title' => 'تحسين جودة المحتوى',
                'text' => 'ركز على إنشاء محتوى قيم ومفيد. استخدم صور جذابة واكتب نصوص مقنعة.',
                'impact' => 6,
                'effort' => 4,
                'priority' => 8,
            ];
        }

        if ($this->kpis['engagement'] < 30) {
            $recommendations[] = [
                'title' => 'زيادة التفاعل مع الآخرين',
                'text' => 'تفاعل مع منشورات الآخرين، اعلق بذكاء، وشارك المحتوى المفيد.',
                'impact' => 5,
                'effort' => 3,
                'priority' => 7,
            ];
        }

        // Check engagement by type
        $engagementByType = $this->analytics['engagement_by_type'] ?? [];
        if (!empty($engagementByType)) {
            $bestType = array_keys($engagementByType, max($engagementByType))[0];
            $worstType = array_keys($engagementByType, min($engagementByType))[0];

            if ($engagementByType[$bestType] > $engagementByType[$worstType] * 2) {
                $recommendations[] = [
                    'title' => 'التركيز على نوع المحتوى الأكثر تفاعلاً',
                    'text' => "محتوى '$bestType' يحصل على تفاعل أفضل. ركز على هذا النوع من المحتوى.",
                    'impact' => 4,
                    'effort' => 2,
                    'priority' => 6,
                ];
            }
        }

        return $recommendations;
    }
}
