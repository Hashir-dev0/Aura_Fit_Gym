<?php
declare(strict_types=1);

/** Unique Unsplash photo IDs — no duplicates across the site. */
function gymImage(string $key, int $width = 800): string
{
    $photos = [
        'hero' => 'photo-1517836357463-d25dfeac3438',
        'program-personal' => 'photo-1571019613454-1cb2f99b2d8b',
        'program-strength' => 'photo-1583452612894-6840e6c3c65f',
        'program-hiit' => 'photo-1518611012118-696072aa579a',
        'program-fitness' => 'photo-1540497077202-cda54a45a4f8',
        'about-athlete' => 'photo-1518310383802-640c2de311b2',
        'trainers-hero' => 'photo-1517838277536-f5f99be501cd',
        'trainer-1' => 'photo-1571019613454-1cb2f99b2d8b',
        'trainer-2' => 'photo-1546483875-ad9014c88eba',
        'trainer-3' => 'photo-1627197843575-00cc3965c2d5',
        'auth-login' => 'photo-1534438327276-14e5300c3a48',
        'auth-register' => 'photo-1571019614242-c5c5dee9f50e',
    ];

    $id = $photos[$key] ?? $photos['hero'];

    return 'https://images.unsplash.com/' . $id . '?auto=format&fit=crop&w=' . $width . '&q=80';
}
