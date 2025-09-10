<?php

namespace App\Services;

use App\Support\DateHelpers;
use Carbon\Carbon;

class ProfileNormalizer
{
    /**
     * Normalize and clean profile data from JSON input
     */
    public function normalize(array $profileData): array
    {
        // Ensure we have arrays for array fields
        $skills = is_array($profileData['skills'] ?? null) ? $profileData['skills'] : [];
        $experiences = is_array($profileData['experiences'] ?? null) ? $profileData['experiences'] : [];
        $posts = is_array($profileData['posts'] ?? null) ? $profileData['posts'] : [];
        $languages = is_array($profileData['languages'] ?? null) ? $profileData['languages'] : [];
        $recommendations = is_array($profileData['recommendations'] ?? null) ? $profileData['recommendations'] : [];
        $target = is_array($profileData['target'] ?? null) ? $profileData['target'] : [];

        $normalized = [
            'name' => $this->cleanString($profileData['name'] ?? ''),
            'headline' => $this->cleanString($profileData['headline'] ?? ''),
            'about' => $this->cleanString($profileData['about'] ?? ''),
            'location' => $this->cleanString($profileData['location'] ?? ''),
            'industry' => $this->cleanString($profileData['industry'] ?? 'software'),
            'followers' => (int) ($profileData['followers'] ?? 0),
            'connections' => (int) ($profileData['connections'] ?? 0),
            'skills' => $this->normalizeSkills($skills),
            'experiences' => $this->normalizeExperiences($experiences),
            'posts' => $this->normalizePosts($posts),
            'languages' => $this->normalizeLanguages($languages),
            'recommendations' => $this->normalizeRecommendations($recommendations),
            'target' => $this->normalizeTarget($target),
        ];

        return $normalized;
    }

    /**
     * Clean and trim string values
     */
    private function cleanString($value): string
    {
        if (!$value || is_array($value)) {
            return '';
        }
        
        return trim((string) $value);
    }

    /**
     * Normalize skills array
     */
    private function normalizeSkills(array $skills): array
    {
        $normalized = [];
        foreach ($skills as $skill) {
            if (is_array($skill)) {
                continue; // Skip arrays
            }
            $cleanSkill = $this->cleanString($skill);
            if ($cleanSkill) {
                $normalized[] = $cleanSkill;
            }
        }
        return array_unique($normalized);
    }

    /**
     * Normalize experiences with date parsing
     */
    private function normalizeExperiences(array $experiences): array
    {
        $normalized = [];
        foreach ($experiences as $exp) {
            $start = DateHelpers::parseYmOrNull($exp['start'] ?? null);
            $end = DateHelpers::parseYmOrNull($exp['end'] ?? null);

            $normalized[] = [
                'title' => $this->cleanString($exp['title'] ?? ''),
                'company' => $this->cleanString($exp['company'] ?? ''),
                'start' => $start ? $start->toDateString() : null,
                'end' => $end ? $end->toDateString() : null,
                'bullets' => $this->normalizeBullets($exp['bullets'] ?? []),
                'months' => DateHelpers::monthsBetweenNullable($start, $end),
            ];
        }
        return $normalized;
    }

    /**
     * Normalize experience bullets
     */
    private function normalizeBullets(array $bullets): array
    {
        $normalized = [];
        foreach ($bullets as $bullet) {
            if (is_array($bullet)) {
                continue; // Skip arrays
            }
            $cleanBullet = $this->cleanString($bullet);
            if ($cleanBullet) {
                $normalized[] = $cleanBullet;
            }
        }
        return $normalized;
    }

    /**
     * Normalize posts with date parsing
     */
    private function normalizePosts(array $posts): array
    {
        $normalized = [];
        foreach ($posts as $post) {
            $postedAt = DateHelpers::parseYmOrNull($post['posted_at'] ?? null);
            
            $normalized[] = [
                'posted_at' => $postedAt ? $postedAt->toDateString() : null,
                'text' => $this->cleanString($post['text'] ?? ''),
                'likes' => (int) ($post['likes'] ?? 0),
                'comments' => (int) ($post['comments'] ?? 0),
                'shares' => (int) ($post['shares'] ?? 0),
                'type' => $this->cleanString($post['type'] ?? 'text'),
            ];
        }
        return $normalized;
    }

    /**
     * Normalize languages array
     */
    private function normalizeLanguages(array $languages): array
    {
        $normalized = [];
        foreach ($languages as $lang) {
            if (is_array($lang)) {
                continue; // Skip arrays
            }
            $cleanLang = $this->cleanString($lang);
            if ($cleanLang) {
                $normalized[] = $cleanLang;
            }
        }
        return array_unique($normalized);
    }

    /**
     * Normalize recommendations data
     */
    private function normalizeRecommendations(array $recommendations): array
    {
        return [
            'received' => (int) ($recommendations['received'] ?? 0),
            'given' => (int) ($recommendations['given'] ?? 0),
        ];
    }

    /**
     * Normalize target keywords and job title
     */
    private function normalizeTarget(array $target): array
    {
        $keywords = $target['keywords'] ?? [];
        $normalizedKeywords = [];
        
        foreach ($keywords as $keyword) {
            if (is_array($keyword)) {
                continue; // Skip arrays
            }
            $cleanKeyword = $this->cleanString($keyword);
            if ($cleanKeyword) {
                $normalizedKeywords[] = $cleanKeyword;
            }
        }

        return [
            'job_title' => $this->cleanString($target['job_title'] ?? ''),
            'keywords' => array_unique($normalizedKeywords),
        ];
    }

    /**
     * Extract and normalize text tokens for analysis
     */
    public function extractTextTokens(array $profileData): array
    {
        $texts = [
            $profileData['headline'] ?? '',
            $profileData['about'] ?? '',
        ];

        // Add experience texts
        foreach ($profileData['experiences'] ?? [] as $exp) {
            $texts[] = $exp['title'] ?? '';
            $texts[] = $exp['company'] ?? '';
            $texts = array_merge($texts, $exp['bullets'] ?? []);
        }

        // Add skills
        $texts = array_merge($texts, $profileData['skills'] ?? []);

        // Add post texts
        foreach ($profileData['posts'] ?? [] as $post) {
            $texts[] = $post['text'] ?? '';
        }

        return $this->tokenizeText(implode(' ', $texts));
    }

    /**
     * Tokenize text into normalized tokens
     */
    private function tokenizeText(string $text): array
    {
        // Convert to lowercase and remove diacritics
        $text = mb_strtolower($text, 'UTF-8');
        $text = $this->removeDiacritics($text);
        
        // Remove punctuation and numbers, keep only letters and spaces
        $text = preg_replace('/[^\p{L}\s]/u', ' ', $text);
        
        // Split into words and filter out empty strings
        $tokens = preg_split('/\s+/', trim($text));
        $tokens = array_filter($tokens, function($token) {
            return !empty($token) && mb_strlen($token) > 1;
        });

        return array_values($tokens);
    }

    /**
     * Remove diacritics from text
     */
    private function removeDiacritics(string $text): string
    {
        $diacritics = [
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
            'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
            'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
            'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
            'ý' => 'y', 'ÿ' => 'y',
            'ñ' => 'n', 'ç' => 'c',
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه',
        ];

        return strtr($text, $diacritics);
    }
}
