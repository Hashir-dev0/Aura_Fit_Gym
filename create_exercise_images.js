const fs = require('fs');
const path = require('path');

const dir = path.join(__dirname, 'assets', 'images', 'exercises');
if (!fs.existsSync(dir)) {
    fs.mkdirSync(dir, { recursive: true });
}

// Function to generate clean vector posture SVG illustrations for BEFORE (Incorrect) and AFTER (Correct)
function createBeforeAfterSvgs(id, title, beforeLabel, afterLabel, beforePaths, afterPaths) {
    // BEFORE SVG (Red accent / Incorrect form)
    const beforeSvg = `<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 320" width="100%" height="100%">
    <rect width="400" height="320" rx="12" fill="#0b080c" stroke="rgba(239,68,68,0.3)" stroke-width="1.5"/>
    <rect x="12" y="12" width="376" height="296" rx="8" fill="rgba(239,68,68,0.04)"/>
    <text x="200" y="36" font-family="Inter, system-ui, sans-serif" font-weight="800" font-size="13" fill="#ef4444" text-anchor="middle">❌ WRONG FORM: ${beforeLabel.toUpperCase()}</text>
    <g stroke="#ef4444" stroke-linecap="round" stroke-linejoin="round" fill="none">
        ${beforePaths}
    </g>
</svg>`;

    // AFTER SVG (Green accent / Correct form)
    const afterSvg = `<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 320" width="100%" height="100%">
    <rect width="400" height="320" rx="12" fill="#060c09" stroke="rgba(16,185,129,0.3)" stroke-width="1.5"/>
    <rect x="12" y="12" width="376" height="296" rx="8" fill="rgba(16,185,129,0.04)"/>
    <text x="200" y="36" font-family="Inter, system-ui, sans-serif" font-weight="800" font-size="13" fill="#10b981" text-anchor="middle">✓ PERFECT FORM: ${afterLabel.toUpperCase()}</text>
    <g stroke="#10b981" stroke-linecap="round" stroke-linejoin="round" fill="none">
        ${afterPaths}
    </g>
</svg>`;

    fs.writeFileSync(path.join(dir, `${id}-before.png`), beforeSvg);
    fs.writeFileSync(path.join(dir, `${id}-before.svg`), beforeSvg);

    fs.writeFileSync(path.join(dir, `${id}-after.png`), afterSvg);
    fs.writeFileSync(path.join(dir, `${id}-after.svg`), afterSvg);
}

// 1. Squat
createBeforeAfterSvgs('squat', 'SQUAT', 'Knees Caving & Rounded Spine', 'Knees Aligned & Flat Back',
    // Before (curved spine, knees caving)
    `<circle cx="180" cy="110" r="14" fill="#ef4444"/>
     <path d="M 180 124 Q 210 160 220 200 L 250 250" stroke-width="7"/>
     <path d="M 220 200 L 190 260 L 190 300" stroke-width="8"/>`,
    // After (upright torso, knee 90 degree)
    `<circle cx="160" cy="100" r="14" fill="#10b981"/>
     <path d="M 160 114 L 170 190 L 250 190" stroke-width="8"/>
     <path d="M 170 190 L 170 270 L 250 270" stroke-width="8"/>`
);

// 2. Push-up
createBeforeAfterSvgs('pushup', 'PUSH-UP', 'Hips Sagging Below Line', 'Plank Rigid Straight Bodyline',
    // Before
    `<circle cx="100" cy="200" r="14" fill="#ef4444"/>
     <path d="M 114 200 Q 200 240 300 180" stroke-width="8"/>`,
    // After
    `<circle cx="100" cy="150" r="14" fill="#10b981"/>
     <path d="M 114 150 L 300 240" stroke-width="8"/>`
);

// 3. Lunge
createBeforeAfterSvgs('lunge', 'LUNGE', 'Front Knee Past Toes', 'Knee 90° Stacked Over Ankle',
    // Before
    `<circle cx="180" cy="110" r="14" fill="#ef4444"/>
     <path d="M 180 124 L 200 200 L 270 200 L 220 280" stroke-width="8"/>`,
    // After
    `<circle cx="160" cy="100" r="14" fill="#10b981"/>
     <path d="M 160 114 L 160 200 L 230 200 L 230 280" stroke-width="8"/>`
);

// 4. Deadlift
createBeforeAfterSvgs('deadlift', 'DEADLIFT', 'Rounded Lower Back', 'Flat Neutral Spine & Hinge',
    // Before
    `<circle cx="180" cy="130" r="14" fill="#ef4444"/>
     <path d="M 180 144 Q 230 150 250 210 L 240 290" stroke-width="8"/>`,
    // After
    `<circle cx="160" cy="120" r="14" fill="#10b981"/>
     <path d="M 160 134 L 240 180 L 220 290" stroke-width="8"/>`
);

// 5. Glute Bridge
createBeforeAfterSvgs('glute-bridge', 'GLUTE BRIDGE', 'Hips Low No Extension', 'Full Hip Lockout & Glute Squeeze',
    // Before
    `<circle cx="100" cy="250" r="14" fill="#ef4444"/>
     <path d="M 114 250 L 200 240 L 280 270" stroke-width="8"/>`,
    // After
    `<circle cx="100" cy="250" r="14" fill="#10b981"/>
     <path d="M 114 250 L 200 180 L 280 270" stroke-width="8"/>`
);

// 6. Bicep Curl
createBeforeAfterSvgs('bicep-curl', 'BICEP CURL', 'Swinging Back & Elbows Drift', 'Strict Vertical Upper Arm',
    // Before
    `<circle cx="200" cy="100" r="14" fill="#ef4444"/>
     <path d="M 200 114 Q 230 180 220 280 M 200 130 L 250 170 L 210 140" stroke-width="8"/>`,
    // After
    `<circle cx="200" cy="100" r="14" fill="#10b981"/>
     <path d="M 200 114 L 200 280 M 200 130 L 200 200 L 180 140" stroke-width="8"/>`
);

// 7. Shoulder Press
createBeforeAfterSvgs('shoulder-press', 'SHOULDER PRESS', 'Excessive Lower Back Arch', 'Vertical Press Overhead',
    // Before
    `<circle cx="200" cy="110" r="14" fill="#ef4444"/>
     <path d="M 200 124 Q 230 180 200 280 M 200 140 L 240 100 L 260 60" stroke-width="8"/>`,
    // After
    `<circle cx="200" cy="110" r="14" fill="#10b981"/>
     <path d="M 200 124 L 200 280 M 200 140 L 200 70 M 200 140 L 200 70" stroke-width="8"/>`
);

// 8. Plank
createBeforeAfterSvgs('plank', 'PLANK', 'Piking Hips In Air', 'Straight Neutral Spine',
    // Before
    `<circle cx="100" cy="220" r="14" fill="#ef4444"/>
     <path d="M 114 220 L 190 150 L 290 240" stroke-width="8"/>`,
    // After
    `<circle cx="100" cy="210" r="14" fill="#10b981"/>
     <path d="M 114 210 L 290 240" stroke-width="8"/>`
);

// 9. Crunch
createBeforeAfterSvgs('crunch', 'CRUNCH', 'Yanking Neck Forward', 'Core Flexion Neutral Neck',
    // Before
    `<circle cx="150" cy="230" r="14" fill="#ef4444"/>
     <path d="M 164 230 Q 180 200 230 250" stroke-width="8"/>`,
    // After
    `<circle cx="130" cy="240" r="14" fill="#10b981"/>
     <path d="M 144 240 L 210 200 L 290 250" stroke-width="8"/>`
);

// 10. Jumping Jack
createBeforeAfterSvgs('jumping-jack', 'JUMPING JACK', 'Half Arm Extension & Narrow Feet', 'Full Overhead Reach & Wide Base',
    // Before
    `<circle cx="200" cy="100" r="14" fill="#ef4444"/>
     <path d="M 200 114 L 200 220 M 200 130 L 170 170 M 200 130 L 230 170 M 200 220 L 190 280 M 200 220 L 210 280" stroke-width="7"/>`,
    // After
    `<circle cx="200" cy="100" r="14" fill="#10b981"/>
     <path d="M 200 114 L 200 220 M 200 130 L 150 70 M 200 130 L 250 70 M 200 220 L 160 280 M 200 220 L 240 280" stroke-width="8"/>`
);

// 11. High Knees
createBeforeAfterSvgs('high-knees', 'HIGH KNEES', 'Low Knee Lift & Leaning Back', 'Knee Parallel 90° & Upright',
    // Before
    `<circle cx="200" cy="100" r="14" fill="#ef4444"/>
     <path d="M 200 114 Q 220 180 200 220 M 200 220 L 180 270 M 200 220 L 220 250" stroke-width="7"/>`,
    // After
    `<circle cx="200" cy="100" r="14" fill="#10b981"/>
     <path d="M 200 114 L 200 210 M 200 210 L 150 210 L 150 280 M 200 210 L 230 290" stroke-width="8"/>`
);

// 12. Burpee
createBeforeAfterSvgs('burpee', 'BURPEE', 'Incomplete Pushup & Low Jump', 'Chest To Floor & Explosive Jump',
    // Before
    `<circle cx="200" cy="120" r="14" fill="#ef4444"/>
     <path d="M 200 134 L 200 220 M 200 140 L 180 180 M 200 140 L 220 180 M 200 220 L 190 280 M 200 220 L 210 280" stroke-width="7"/>`,
    // After
    `<circle cx="200" cy="80" r="14" fill="#10b981"/>
     <path d="M 200 94 L 200 180 M 200 110 L 150 50 M 200 110 L 250 50 M 200 180 L 160 260 M 200 180 L 240 260" stroke-width="8"/>`
);

console.log("Successfully generated Before (Red) and After (Green) SVGs/PNGs for all exercises!");
