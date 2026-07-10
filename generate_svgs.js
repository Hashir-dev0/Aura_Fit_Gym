const fs = require('fs');
const path = require('path');

const dir = path.join(__dirname, 'assets', 'images', 'body-types');
if (!fs.existsSync(dir)) {
    fs.mkdirSync(dir, { recursive: true });
}

function generateSvg(id, title, color, scaleX, scaleY, torsoScaleX, isFemale) {
    // A stylized minimalist body shape
    const head = `<circle cx="50" cy="20" r="12" />`;
    
    // Male: broad shoulders. Female: narrower shoulders, wider hips
    let torso;
    let arms;
    let legs;
    
    if (isFemale) {
        torso = `<path d="M 38 40 Q 50 35 62 40 L 60 100 Q 50 110 40 100 Z" transform="scale(${torsoScaleX}, 1) translate(${(1-torsoScaleX)*50}, 0)" />`;
        arms = `
            <path d="M 38 40 Q 25 70 30 100 L 35 100 Q 30 70 42 45 Z" />
            <path d="M 62 40 Q 75 70 70 100 L 65 100 Q 70 70 58 45 Z" />
        `;
        legs = `
            <path d="M 40 100 L 35 180 L 45 180 L 48 105 Z" />
            <path d="M 60 100 L 65 180 L 55 180 L 52 105 Z" />
        `;
    } else {
        // V-Taper male
        torso = `<path d="M 30 35 Q 50 30 70 35 L 60 100 Q 50 105 40 100 Z" transform="scale(${torsoScaleX}, 1) translate(${(1-torsoScaleX)*50}, 0)" />`;
        arms = `
            <path d="M 30 35 L 15 90 L 25 90 L 35 50 Z" />
            <path d="M 70 35 L 85 90 L 75 90 L 65 50 Z" />
        `;
        legs = `
            <path d="M 40 100 L 35 180 L 45 180 L 48 105 Z" />
            <path d="M 60 100 L 65 180 L 55 180 L 52 105 Z" />
        `;
    }

    const svg = `<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 200" width="100%" height="100%">
    <title>${title}</title>
    <g fill="${color}" transform="scale(${scaleX}, ${scaleY}) translate(${(1-scaleX)*50}, ${(1-scaleY)*100})">
        ${head}
        ${torso}
        ${arms}
        ${legs}
    </g>
</svg>`;

    fs.writeFileSync(path.join(dir, `${id}.svg`), svg);
}

// Generate the 8 images
const color = "currentColor"; // use currentColor so CSS can style it

generateSvg('male-lean-athletic', 'Male Lean Athletic', color, 1, 1, 0.9, false);
generateSvg('male-muscular-bulk', 'Male Muscular Bulk', color, 1.15, 1, 1.2, false);
generateSvg('male-shredded', 'Male Shredded', color, 1.05, 1, 1.1, false);
generateSvg('male-powerlifter', 'Male Powerlifter', color, 1.2, 0.95, 1.3, false);

generateSvg('female-toned-lean', 'Female Toned & Lean', color, 0.9, 1, 0.9, true);
generateSvg('female-curvy-fit', 'Female Curvy Fit', color, 1, 1, 1.1, true);
generateSvg('female-athletic', 'Female Athletic', color, 1.05, 1, 1, true);
generateSvg('female-slim-strong', 'Female Slim & Strong', color, 0.85, 1.05, 0.8, true);

console.log("SVGs generated in assets/images/body-types/");
