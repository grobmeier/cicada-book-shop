<?php $theme = $number % 3; ?>
<div class="plate c<?= $theme ?>" aria-hidden="true">
<div class="book">
<div class="series"><?= $e($shop['name']) ?><span>№ <?= sprintf('%02d', $number + 1) ?></span></div>
<div class="title"><?= $e($book['title']) ?></div>
<div class="writer"><?= $e($book['author']) ?></div>
<svg viewBox="0 0 240 180" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
<?php if ($theme === 0): ?>
<circle cx="162" cy="77" r="53" fill="#ffdb83"/>
<path fill="#fff0c8" d="M77 62q0-12 17-11q6-23 32-13q22-32 44 2q20-6 28 9q28 1 29 13ZM-5 80q12-23 40-17q20-18 37 4q26-3 32 13Z"/>
<path fill="#cc502b" d="M0 94 46 83 92 96 138 77 165 88 196 80 240 96V180H0Z"/>
<path fill="#984032" d="M0 94Q52 87 133 127L240 86V180H0Z"/>
<path fill="#272f28" d="M0 110Q60 133 130 117T240 112V180H0Z"/>
<?php for ($j=0; $j<10; $j++): ?>
<path transform="translate(0 <?= $j*5 ?>)" d="M0 160Q134 95 240 117" stroke="#fdad68" fill="none" stroke-width="1.25"/>
<?php endfor ?>
<path d="M34 28q8-1 12 4q4-8 12-10M58 42q6-1 8 3q2-6 10-7" stroke="#282720" stroke-width="2" fill="none"/>
<?php elseif ($theme === 1): ?>
<circle cx="72" cy="57" r="37" fill="#fbe8bf"/>
<path fill="#65c8c0" d="M0 74H240V180H0Z"/>
<path fill="#147a84" d="M0 100Q90 126 145 77Q200 22 240 58V180H0Z"/>
<path fill="#102f3c" d="M0 131Q97 176 172 95Q198 66 240 76V180H0Z"/>
<?php for ($j=0; $j<17; $j++): ?>
<path transform="translate(0 <?= $j*6 ?>)" d="M-5 94Q69 136 151 71Q190 37 245 48" stroke="#fff1cd" stroke-width="1.6" fill="none"/>
<?php endfor ?>
<path fill="#102f3c" d="M0 83 45 67 77 76 101 83Z"/>
<?php else: ?>
<path d="M178 8a34 34 0 1 0 33 49a40 40 0 0 1-33-49" fill="#ffebae"/>
<?php for ($j=1; $j<=40; $j++): ?>
<circle cx="<?= ($j*109 + $j*$j)%233 + 3 ?>" cy="<?= ($j*$j*13 + $j*5)%89 + 3 ?>" r="<?= $j%5 ? 0.9 : 1.8 ?>" fill="#fff6da"/>
<?php endfor ?>
<path d="M0 103 58 76 82 90 114 56 160 105 205 89 240 102V180H0Z" fill="#8b85b9"/>
<path d="M0 113 55 95 98 110 167 78 240 121V180H0Z" fill="#524e83"/>
<g fill="#141d33">
<path d="M0 110Q135 175 240 108V180H0Z"/>
<?php for ($j=0; $j<=16; $j++): ?>
<path transform="translate(<?= $j*15 ?> 150) scale(1 <?= 0.25 + abs($j-8)/13 + ($j*17%5)/10 ?>)" d="M-16 0-5-27H-13L-4-48H-9L0-85 9-48H4L13-27H5L16 0Z"/>
<?php endfor ?>
</g>
<?php endif ?>
</svg>
</div>
</div>
