<?php
return [
    'name' => 'Field Editions',
    'tagline' => 'Small books for curious walks.',
    'demo' => true,
    'origin' => '', // In seller mode, set this to the HTTPS origin of your shop.
    'books' => [
        'sky' => [
            'title' => 'Reading the Sky',
            'author' => 'Ada Finch',
            'description' => 'Three ways to watch a cloud change shape. Start with a roofline, a patch of blue and five quiet minutes.',
            'price' => '€4',
            'file' => 'reading-the-sky.txt',
            'checkout' => null,
        ],
        'tide' => [
            'title' => 'At the Tide Line',
            'author' => 'Robin Vale',
            'description' => 'A walk along the crooked line of shells, driftwood and sea grass that the water leaves behind.',
            'price' => '€6',
            'file' => 'at-the-tide-line.txt',
            'checkout' => null,
        ],
        'night' => [
            'title' => 'After Dark',
            'author' => 'Kit Moss',
            'description' => 'Follow the last light through a familiar street. A short guide to silhouettes, colour and the sounds between footsteps.',
            'price' => '€5',
            'file' => 'after-dark.txt',
            'checkout' => null,
        ],
    ],
];
