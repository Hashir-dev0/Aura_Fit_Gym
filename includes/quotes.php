<?php
declare(strict_types=1);

/** Gym motivation quotes for AuraFit branding. */
function gymQuotes(): array
{
    return [
        [
            'text' => 'The only bad workout is the one that didn\'t happen.',
            'author' => 'AuraFit Community',
        ],
        [
            'text' => 'Your body can stand almost anything. It\'s your mind you have to convince.',
            'author' => 'Fitness Wisdom',
        ],
        [
            'text' => 'Discipline is choosing between what you want now and what you want most.',
            'author' => 'AuraFit Mindset',
        ],
        [
            'text' => 'Don\'t wish for a stronger body. Work for it — one rep at a time.',
            'author' => 'AuraFit Training',
        ],
        [
            'text' => 'The pain you feel today is the strength you\'ll feel tomorrow.',
            'author' => 'Gym Motivation',
        ],
        [
            'text' => 'At AuraFit, every session is a step toward the strongest version of you.',
            'author' => 'AuraFit',
        ],
    ];
}

function randomGymQuote(): array
{
    $quotes = gymQuotes();
    return $quotes[array_rand($quotes)];
}
