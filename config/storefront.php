<?php

return [
    // Synthetic catalogue seeder input. Public storefront requests read the database.
    'categories' => [
        'rings' => [
            'label' => 'Rings',
            'description' => 'Sculptural bands and soft, rounded silhouettes.',
            'image' => 'ring',
            'alt' => 'Polished sculptural ring on a light stone surface',
        ],
        'earrings' => [
            'label' => 'Earrings',
            'description' => 'Curved forms and subtle movement.',
            'image' => 'earrings',
            'alt' => 'Pair of curved gold-tone earrings on folds of bronze fabric',
        ],
        'necklaces' => [
            'label' => 'Necklaces',
            'description' => 'Fine lines and pendant shapes with room to breathe.',
            'image' => 'necklace',
            'alt' => 'Pendant necklace arranged on a light textured surface',
        ],
        'bracelets' => [
            'label' => 'Bracelets',
            'description' => 'Expressive contours for the wrist.',
            'image' => 'bracelet',
            'alt' => 'Sculptural gold-tone bracelet on dark green fabric',
        ],
        'pendants' => ['label' => 'Pendants', 'description' => 'Pendant design studies.', 'image' => 'necklace', 'alt' => 'Gold-tone teardrop pendant', 'parent' => 'necklaces'],
        'bangles' => ['label' => 'Bangles', 'description' => 'Sculptural bangle design studies.', 'image' => 'bracelet', 'alt' => 'Polished bangle', 'parent' => 'bracelets'],
        'chains' => ['label' => 'Chains', 'description' => 'Fine chain design studies.', 'image' => 'necklace', 'alt' => 'A fine chain on textured stone', 'parent' => 'necklaces'],
        'bridal' => ['label' => 'Bridal jewellery', 'description' => 'Occasion design studies.', 'image' => 'bridal', 'alt' => 'Jewellery arranged for an occasion'],
        'gold' => ['label' => 'Gold jewellery', 'description' => 'Warm-toned design studies.', 'image' => 'ring', 'alt' => 'Ring with a warm metal tone'],
        'diamonds' => ['label' => 'Diamond jewellery', 'description' => 'Design studies for stone-set jewellery.', 'image' => 'earrings', 'alt' => 'Sculptural earring design study'],
        'silver' => ['label' => 'Silver jewellery', 'description' => 'Reserved for approved product imagery.', 'image' => null, 'alt' => null, 'status' => 'inactive'],
        'anklets' => ['label' => 'Anklets', 'description' => 'Reserved for approved product imagery.', 'image' => null, 'alt' => null, 'status' => 'inactive'],
    ],
    'pieces' => [
        'contour-ring' => [
            'title' => 'Contour Ring',
            'category' => 'rings',
            'description' => 'A pale oval centre rests within a band that folds gently inward along its polished edge.',
            'image' => 'ring',
            'alt' => 'Sculptural gold-tone ring surrounding a pale oval centre',
        ],
        'arc-earrings' => [
            'title' => 'Arc Earrings',
            'category' => 'earrings',
            'description' => 'A study in curvature, with soft, mirrored lines and an open silhouette.',
            'image' => 'earrings',
            'alt' => 'A pair of softly curved gold-tone earrings',
        ],
        'trace-necklace' => [
            'title' => 'Trace Necklace',
            'category' => 'necklaces',
            'description' => 'A fine necklace with a sculptural pendant, drawn around a single continuous line.',
            'image' => 'necklace',
            'alt' => 'Fine chain with a teardrop-shaped pendant framing a round pale centre',
        ],
        'fold-bracelet' => [
            'title' => 'Fold Bracelet',
            'category' => 'bracelets',
            'description' => 'A broad form with a gentle bend that alternates between shade and reflected light.',
            'image' => 'bracelet',
            'alt' => 'Polished gold-tone bracelet with a curved profile',
        ],
    ],
];
