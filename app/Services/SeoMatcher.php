<?php

namespace App\Services;

class SeoMatcher
{
    public function cosineSimilarity(string $a, string $b, array $stopwords = []): float
    {
        $a = $this->normalize($a, $stopwords);
        $b = $this->normalize($b, $stopwords);
        $va = $this->tf($a);
        $vb = $this->tf($b);

        $dot = 0.0; $na = 0.0; $nb = 0.0;
        $keys = array_unique(array_merge(array_keys($va), array_keys($vb)));
        foreach($keys as $k){
            $xa = $va[$k] ?? 0; $xb = $vb[$k] ?? 0;
            $dot += $xa * $xb;
            $na += $xa * $xa;
            $nb += $xb * $xb;
        }
        if($na == 0 || $nb == 0) return 0.0;
        return $dot / (sqrt($na) * sqrt($nb));
    }

    public function normalize(string $text, array $stopwords): array
    {
        $t = mb_strtolower($text, 'UTF-8');
        $t = preg_replace('/[\p{P}\p{S}\d]+/u', ' ', $t);
        $parts = preg_split('/\s+/u', trim($t)) ?: [];
        $stop = array_fill_keys($stopwords, true);
        $tokens = [];
        foreach($parts as $w){
            if($w === '' || isset($stop[$w])) continue;
            $tokens[] = $w;
        }
        return $tokens;
    }

    private function tf(array $tokens): array
    {
        $out = [];
        foreach($tokens as $w){ $out[$w] = ($out[$w] ?? 0) + 1; }
        return $out;
    }
}
