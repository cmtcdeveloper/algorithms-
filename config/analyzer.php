<?php

return [
    'weights' => [
        'profile_quality' => 0.20,
        'content_quality' => 0.20,
        'activity'        => 0.20,
        'network'         => 0.15,
        'seo'             => 0.15,
        'trust'           => 0.10,
    ],
    'ideal' => [
        'headline_min' => 40,
        'headline_max' => 120,
        'about_min'    => 600,
        'about_max'    => 1500,
        'skills_min'   => 15,
        'posts_per_week_min' => 2,
        'recommendations_received_min' => 2,
        'recommendations_given_min'    => 1,
        'core_skills_bonus_max'        => 5,
    ],
    'core_skills' => [
        // Extend per industry
        'software' => ['Laravel','PHP','MySQL','REST','Git','Queues','Redis','Docker','Testing'],
        'marketing'=> ['SEO','Content','Analytics','Copywriting','Social Media','Branding'],
    ],
    'stopwords' => [
        // Minimal EN/AR list for cosine similarity
        'en' => ['the','and','of','to','in','a','for','on','with','as','by','an','is','are','from','that','this','it','be','or'],
        'ar' => ['من','في','على','الى','إلى','عن','أن','إن','و','او','أو','هذا','هذه','هو','هي','كان','كانت','مع'],
    ],
];
