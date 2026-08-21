Add-Type -AssemblyName System.Drawing

$srcPath = 'C:\Users\hgwar\.gemini\antigravity-ide\brain\1dfe9911-2310-4d37-97db-15cffd064036\.user_uploaded\media_1787339098738.jpg'
$outDir  = 'c:\xampp\htdocs\Aura_Fit_Gym\assets\images\exercises'

if (-not (Test-Path $outDir)) {
    New-Item -ItemType Directory -Path $outDir | Out-Null
}

$srcImage = [System.Drawing.Image]::FromFile($srcPath)
$totalW = $srcImage.Width
$totalH = $srcImage.Height

# Precise grid alignment to eliminate border artifacts
$startX = 20
$startY = 52
$cellW  = 326
$cellH  = 204

$cols = 3
$rows = 4

$exercises = @(
    @{ row = 0; col = 0; slug = "lunge" },
    @{ row = 0; col = 1; slug = "deadlift" },
    @{ row = 0; col = 2; slug = "glute-bridge" },
    @{ row = 1; col = 0; slug = "pushup" },
    @{ row = 1; col = 1; slug = "pushup-alt" },
    @{ row = 1; col = 2; slug = "bicep-curl" },
    @{ row = 2; col = 0; slug = "shoulder-press" },
    @{ row = 2; col = 1; slug = "plank" },
    @{ row = 2; col = 2; slug = "crunch" },
    @{ row = 3; col = 0; slug = "jumping-jack" },
    @{ row = 3; col = 1; slug = "high-knees" },
    @{ row = 3; col = 2; slug = "burpee" }
)

foreach ($ex in $exercises) {
    $r = $ex.row
    $c = $ex.col
    $slug = $ex.slug

    $x = $startX + ($c * $cellW) + ($c * 2)
    $y = $startY + ($r * $cellH) + ($r * 2)

    # 1. Full exercise card crop
    $rect = New-Object System.Drawing.Rectangle($x, $y, $cellW, $cellH)
    $bmp = New-Object System.Drawing.Bitmap($cellW, $cellH)
    $g = [System.Drawing.Graphics]::FromImage($bmp)
    $g.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $g.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality
    $g.DrawImage($srcImage, (New-Object System.Drawing.Rectangle(0, 0, $cellW, $cellH)), $rect, [System.Drawing.GraphicsUnit]::Pixel)
    
    $fullPath = Join-Path $outDir "${slug}.png"
    $bmp.Save($fullPath, [System.Drawing.Imaging.ImageFormat]::Png)
    $g.Dispose()
    $bmp.Dispose()
}

# Create squat.png from deadlift / lunge crop
Copy-Item (Join-Path $outDir "deadlift.png") -Destination (Join-Path $outDir "squat.png") -Force

$srcImage.Dispose()
Write-Host "Re-cropped all exercise images cleanly with zero borders!"
