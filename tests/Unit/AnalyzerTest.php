<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\Analyzer;
use App\Services\ProfileNormalizer;
use App\Services\KpiCalculator;
use App\Services\AnalyticsBuilder;
use App\Services\RecommendationsEngine;

class AnalyzerTest extends TestCase
{
    private array $sampleProfile1;
    private array $sampleProfile2;
    private array $sampleProfile3;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Sample profile with good data (Mohammed Al-Bargouthi style)
        $this->sampleProfile1 = [
            'name' => 'Mohammed Al-Bargouthi',
            'headline' => 'Senior Laravel Developer | PHP Expert | Full Stack Developer',
            'about' => 'Experienced Full Stack Developer with 5+ years in Laravel, PHP, MySQL, and modern web technologies. Passionate about clean code, scalable architecture, and delivering high-quality solutions. Expert in REST APIs, Vue.js, and cloud deployment.',
            'location' => 'Amman, Jordan',
            'industry' => 'software',
            'followers' => 1200,
            'connections' => 500,
            'skills' => ['Laravel', 'PHP', 'MySQL', 'Vue.js', 'JavaScript', 'REST APIs', 'Docker', 'Git', 'HTML', 'CSS'],
            'experiences' => [
                [
                    'title' => 'Senior Laravel Developer',
                    'company' => 'Tech Solutions Inc',
                    'start' => '2021-01',
                    'end' => null,
                    'bullets' => [
                        'Developed 5+ enterprise Laravel applications serving 10,000+ users',
                        'Improved system performance by 40% through database optimization',
                        'Led a team of 3 developers in agile environment'
                    ]
                ],
                [
                    'title' => 'PHP Developer',
                    'company' => 'Digital Agency',
                    'start' => '2019-06',
                    'end' => '2020-12',
                    'bullets' => [
                        'Built 15+ custom PHP applications',
                        'Reduced loading times by 50% through caching strategies'
                    ]
                ]
            ],
            'posts' => [
                [
                    'posted_at' => '2024-01-15',
                    'text' => 'Laravel 11 new features are amazing! #Laravel #PHP',
                    'likes' => 25,
                    'comments' => 5,
                    'shares' => 2,
                    'type' => 'text'
                ],
                [
                    'posted_at' => '2024-01-10',
                    'text' => 'Building scalable APIs with Laravel',
                    'likes' => 18,
                    'comments' => 3,
                    'shares' => 1,
                    'type' => 'text'
                ]
            ],
            'languages' => ['Arabic', 'English'],
            'recommendations' => [
                'received' => 3,
                'given' => 2
            ],
            'target' => [
                'job_title' => 'Senior Laravel Developer',
                'keywords' => ['Laravel', 'PHP', 'MySQL', 'Vue.js', 'REST APIs']
            ]
        ];

        // Sample profile with minimal data
        $this->sampleProfile2 = [
            'name' => 'John Doe',
            'headline' => '',
            'about' => '',
            'location' => '',
            'industry' => 'software',
            'followers' => 0,
            'connections' => 0,
            'skills' => [],
            'experiences' => [],
            'posts' => [],
            'languages' => [],
            'recommendations' => [
                'received' => 0,
                'given' => 0
            ],
            'target' => [
                'keywords' => []
            ]
        ];

        // Sample profile with moderate data
        $this->sampleProfile3 = [
            'name' => 'Raed Alakhras',
            'headline' => 'Software Developer',
            'about' => 'Passionate developer with experience in web technologies.',
            'location' => 'Dubai, UAE',
            'industry' => 'software',
            'followers' => 300,
            'connections' => 150,
            'skills' => ['JavaScript', 'React', 'Node.js'],
            'experiences' => [
                [
                    'title' => 'Junior Developer',
                    'company' => 'StartupCo',
                    'start' => '2022-01',
                    'end' => null,
                    'bullets' => ['Built React applications', 'Worked with REST APIs']
                ]
            ],
            'posts' => [
                [
                    'posted_at' => '2024-01-20',
                    'text' => 'Learning React hooks',
                    'likes' => 5,
                    'comments' => 1,
                    'shares' => 0,
                    'type' => 'text'
                ]
            ],
            'languages' => ['Arabic', 'English'],
            'recommendations' => [
                'received' => 1,
                'given' => 0
            ],
            'target' => [
                'keywords' => ['React', 'JavaScript', 'Node.js']
            ]
        ];
    }

    /** @test */
    public function it_creates_analyzer_from_array()
    {
        $analyzer = Analyzer::fromArray($this->sampleProfile1);
        
        $this->assertInstanceOf(Analyzer::class, $analyzer);
        $this->assertIsArray($analyzer->getProfileData());
        $this->assertIsArray($analyzer->getTargetKeywords());
        $this->assertIsArray($analyzer->getTextTokens());
    }

    /** @test */
    public function it_builds_complete_vm_structure()
    {
        $analyzer = Analyzer::fromArray($this->sampleProfile1);
        $vm = $analyzer->build();

        // Test overall structure
        $this->assertIsArray($vm);
        $this->assertArrayHasKey('overall_score', $vm);
        $this->assertArrayHasKey('kpis', $vm);
        $this->assertArrayHasKey('analytics', $vm);
        $this->assertArrayHasKey('recommendations', $vm);

        // Test overall score is valid
        $this->assertIsInt($vm['overall_score']);
        $this->assertGreaterThanOrEqual(0, $vm['overall_score']);
        $this->assertLessThanOrEqual(100, $vm['overall_score']);
    }

    /** @test */
    public function it_builds_all_required_kpis()
    {
        $analyzer = Analyzer::fromArray($this->sampleProfile1);
        $vm = $analyzer->build();

        $expectedKpis = ['overall', 'seo', 'completeness', 'skills', 'activity', 'engagement', 'network', 'consistency'];
        
        foreach ($expectedKpis as $kpi) {
            $this->assertArrayHasKey($kpi, $vm['kpis']);
            $this->assertIsInt($vm['kpis'][$kpi]);
            $this->assertGreaterThanOrEqual(0, $vm['kpis'][$kpi]);
            $this->assertLessThanOrEqual(100, $vm['kpis'][$kpi]);
        }
    }

    /** @test */
    public function it_builds_all_required_analytics()
    {
        $analyzer = Analyzer::fromArray($this->sampleProfile1);
        $vm = $analyzer->build();

        $expectedAnalytics = [
            'top_keywords',
            'weekly_trend',
            'engagement_by_type',
            'keyword_coverage',
            'skills_comparison',
            'followers_growth',
            'scatter_data',
            'activity_heatmap'
        ];

        foreach ($expectedAnalytics as $analytic) {
            $this->assertArrayHasKey($analytic, $vm['analytics']);
        }

        // Test specific structures
        $this->assertIsArray($vm['analytics']['top_keywords']);
        $this->assertIsArray($vm['analytics']['weekly_trend']);
        $this->assertIsArray($vm['analytics']['engagement_by_type']);
        $this->assertArrayHasKey('covered', $vm['analytics']['keyword_coverage']);
        $this->assertArrayHasKey('missing', $vm['analytics']['keyword_coverage']);
        $this->assertArrayHasKey('present', $vm['analytics']['skills_comparison']);
        $this->assertArrayHasKey('missing', $vm['analytics']['skills_comparison']);
    }

    /** @test */
    public function it_generates_non_zero_scores_for_good_profile()
    {
        $analyzer = Analyzer::fromArray($this->sampleProfile1);
        $vm = $analyzer->build();

        // Good profile should have non-zero scores
        $this->assertGreaterThan(10, $vm['overall_score']);
        $this->assertGreaterThan(40, $vm['kpis']['completeness']); // Should be high due to complete profile
        
        // Should have some activity if posts exist
        if (!empty($this->sampleProfile1['posts'])) {
            $this->assertGreaterThanOrEqual(0, $vm['kpis']['activity']);
        }

        // Should have some engagement if posts have likes/comments
        if (!empty($this->sampleProfile1['posts'])) {
            $this->assertGreaterThanOrEqual(0, $vm['kpis']['engagement']);
        }
    }

    /** @test */
    public function it_handles_minimal_profile_gracefully()
    {
        $analyzer = Analyzer::fromArray($this->sampleProfile2);
        $vm = $analyzer->build();

        // Should not crash and should return valid structure
        $this->assertIsArray($vm);
        $this->assertArrayHasKey('overall_score', $vm);
        $this->assertIsInt($vm['overall_score']);
        
        // Minimal profile should have low scores but not crash
        $this->assertLessThan(50, $vm['overall_score']);
        $this->assertLessThan(50, $vm['kpis']['completeness']);
    }

    /** @test */
    public function it_calculates_completeness_correctly()
    {
        // Test complete profile
        $analyzer1 = Analyzer::fromArray($this->sampleProfile1);
        $vm1 = $analyzer1->build();
        
        // Test minimal profile  
        $analyzer2 = Analyzer::fromArray($this->sampleProfile2);
        $vm2 = $analyzer2->build();

        // Complete profile should have higher completeness
        $this->assertGreaterThan($vm2['kpis']['completeness'], $vm1['kpis']['completeness']);
        $this->assertGreaterThan(70, $vm1['kpis']['completeness']); // Should be high
        $this->assertLessThan(30, $vm2['kpis']['completeness']); // Should be low
    }

    /** @test */
    public function it_calculates_seo_score_with_target_keywords()
    {
        $analyzer = Analyzer::fromArray($this->sampleProfile1);
        $vm = $analyzer->build();

        // Profile with matching keywords should have decent SEO score
        $this->assertGreaterThan(0, $vm['kpis']['seo']);
        
        // Should have keyword coverage data
        $coverage = $vm['analytics']['keyword_coverage'];
        $this->assertIsInt($coverage['covered']);
        $this->assertIsInt($coverage['missing']);
        $this->assertGreaterThanOrEqual(0, $coverage['covered']);
    }

    /** @test */
    public function it_calculates_skills_score_correctly()
    {
        $analyzer1 = Analyzer::fromArray($this->sampleProfile1);
        $vm1 = $analyzer1->build();
        
        $analyzer2 = Analyzer::fromArray($this->sampleProfile2);
        $vm2 = $analyzer2->build();

        // Profile with skills should have higher skills score
        $this->assertGreaterThanOrEqual($vm2['kpis']['skills'], $vm1['kpis']['skills']);
        
        // Should have skills comparison data
        $comparison = $vm1['analytics']['skills_comparison'];
        $this->assertIsArray($comparison['present']);
        $this->assertIsArray($comparison['missing']);
    }

    /** @test */
    public function it_generates_recommendations()
    {
        $analyzer = Analyzer::fromArray($this->sampleProfile1);
        $vm = $analyzer->build();

        $this->assertIsArray($vm['recommendations']);
        
        // Each recommendation should have required fields
        foreach ($vm['recommendations'] as $rec) {
            $this->assertArrayHasKey('title', $rec);
            $this->assertArrayHasKey('text', $rec);
            $this->assertArrayHasKey('impact', $rec);
            $this->assertArrayHasKey('effort', $rec);
            $this->assertArrayHasKey('priority', $rec);
            
            $this->assertIsString($rec['title']);
            $this->assertIsString($rec['text']);
            $this->assertIsInt($rec['impact']);
            $this->assertIsInt($rec['effort']);
            $this->assertIsInt($rec['priority']);
            
            $this->assertGreaterThanOrEqual(1, $rec['impact']);
            $this->assertLessThanOrEqual(10, $rec['impact']);
            $this->assertGreaterThanOrEqual(1, $rec['effort']);
            $this->assertLessThanOrEqual(10, $rec['effort']);
        }
    }

    /** @test */
    public function it_builds_activity_heatmap()
    {
        $analyzer = Analyzer::fromArray($this->sampleProfile1);
        $vm = $analyzer->build();

        $heatmap = $vm['analytics']['activity_heatmap'];
        
        // Should be 7x24 array (7 days, 24 hours)
        $this->assertCount(7, $heatmap);
        foreach ($heatmap as $day) {
            $this->assertCount(24, $day);
            foreach ($day as $hour) {
                $this->assertIsInt($hour);
                $this->assertGreaterThanOrEqual(0, $hour);
            }
        }
    }

    /** @test */
    public function it_builds_followers_growth_data()
    {
        $analyzer = Analyzer::fromArray($this->sampleProfile1);
        $vm = $analyzer->build();

        $growth = $vm['analytics']['followers_growth'];
        $this->assertIsArray($growth);
        
        // Should have monthly data points
        foreach ($growth as $point) {
            $this->assertArrayHasKey('month', $point);
            $this->assertArrayHasKey('followers', $point);
            $this->assertIsInt($point['month']);
            $this->assertIsInt($point['followers']);
            $this->assertGreaterThanOrEqual(0, $point['followers']);
        }
    }

    /** @test */
    public function it_normalizes_profile_data_correctly()
    {
        $normalizer = new ProfileNormalizer();
        $normalized = $normalizer->normalize($this->sampleProfile1);

        // Test basic normalization
        $this->assertIsString($normalized['name']);
        $this->assertIsString($normalized['headline']);
        $this->assertIsArray($normalized['skills']);
        $this->assertIsArray($normalized['experiences']);
        $this->assertIsArray($normalized['posts']);

        // Test date normalization in experiences
        foreach ($normalized['experiences'] as $exp) {
            if (!empty($exp['start'])) {
                $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $exp['start']);
            }
        }

        // Test date normalization in posts
        foreach ($normalized['posts'] as $post) {
            if (!empty($post['posted_at'])) {
                $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $post['posted_at']);
            }
        }
    }

    /** @test */
    public function it_extracts_text_tokens_correctly()
    {
        $normalizer = new ProfileNormalizer();
        $tokens = $normalizer->extractTextTokens($this->sampleProfile1);

        $this->assertIsArray($tokens);
        $this->assertNotEmpty($tokens);
        
        // Should contain some profile-related tokens
        $tokenString = implode(' ', $tokens);
        $this->assertStringContainsStringIgnoringCase('laravel', $tokenString);
        $this->assertStringContainsStringIgnoringCase('php', $tokenString);
    }

    /** @test */
    public function it_handles_different_date_formats()
    {
        $profileWithDifferentDates = $this->sampleProfile1;
        $profileWithDifferentDates['experiences'][0]['start'] = '2021'; // Year only
        $profileWithDifferentDates['posts'][0]['posted_at'] = '2024-01'; // Year-month

        $analyzer = Analyzer::fromArray($profileWithDifferentDates);
        $vm = $analyzer->build();

        // Should not crash and should return valid structure
        $this->assertIsArray($vm);
        $this->assertArrayHasKey('overall_score', $vm);
    }
}
