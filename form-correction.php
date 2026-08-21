<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
requireOnboardingComplete();

$user = currentUserWithProfile();
$pageTitle = 'AI Form Correction - AuraFit';
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>
<link rel="stylesheet" href="assets/css/form-correction.css">

<main class="form-correction">
  <section class="form-correction__hero">
    <div class="container form-correction__hero-inner">
      <div>
        <span class="section__eyebrow">Client-side pose coaching</span>
        <h1 class="form-correction__title">AI Form Correction</h1>
        <p class="form-correction__intro">
          Open your webcam, choose an exercise, and get live posture feedback while MediaPipe Pose tracks your movement in the browser.
        </p>
      </div>
      <a href="dashboard.php" class="btn btn--ghost btn--sm">Back to Dashboard</a>
    </div>
  </section>

  <section class="form-correction__workspace container" aria-label="Real-time form correction">
    <div class="form-correction__stage">
      <div class="pose-view" id="poseView">
        <video class="pose-view__video" id="inputVideo" playsinline muted></video>
        <canvas class="pose-view__canvas" id="outputCanvas"></canvas>
        <button class="pose-view__status pose-view__toggle" id="cameraToggleBtn" type="button">Turn Camera On</button>
        <button class="pose-view__fullscreen-toggle js-fullscreen-toggle" id="fullscreenBtn" type="button" title="Full Screen HUD">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg>
          <span>Full Screen</span>
        </button>
      </div>

      <div class="form-controls" aria-label="Session controls">
        <label class="form-controls__field" for="exerciseSelect">
          <span>Exercise</span>
          <select id="exerciseSelect">
            <optgroup label="Legs &amp; Lower Body">
              <option value="squat">Squats</option>
              <option value="lunge">Lunges</option>
              <option value="deadlift">Deadlifts</option>
              <option value="glute-bridge">Glute Bridges</option>
            </optgroup>
            <optgroup label="Chest, Shoulders &amp; Arms">
              <option value="pushup">Push-Ups</option>
              <option value="bicep-curl">Bicep Curls</option>
              <option value="shoulder-press">Overhead Shoulder Press</option>
            </optgroup>
            <optgroup label="Core &amp; Stability">
              <option value="plank">Plank Hold</option>
              <option value="crunch">Crunches / Sit-Ups</option>
            </optgroup>
            <optgroup label="Cardio &amp; Full Body">
              <option value="jumping-jack">Jumping Jacks</option>
              <option value="high-knees">High Knees</option>
              <option value="burpee">Burpees</option>
            </optgroup>
          </select>
        </label>
        <button class="btn btn--primary" id="startCameraBtn" type="button">Turn Camera On</button>
        <button class="btn btn--outline" id="voiceToggleBtn" type="button" title="Toggle Spoken Voice Feedback">🔊 Voice: On</button>
        <button class="btn btn--outline" id="resetSessionBtn" type="button">Reset</button>
      </div>

      <div class="exercise-preview" style="margin-top: 24px; text-align: center; background: rgba(10, 15, 26, 0.85); padding: 18px; border-radius: 12px; border: 1px solid rgba(185, 28, 44, 0.35); backdrop-filter: blur(12px);">
        <h3 style="margin-top: 0; margin-bottom: 14px; font-size: 1.05rem; color: #ffffff; text-transform: uppercase; letter-spacing: 0.05em; display: flex; align-items: center; justify-content: center; gap: 8px;">
          <span style="color: #b91c2c;"> TARGET POSTURE</span> GUIDE
        </h3>
        <div style="border-radius: 10px; overflow: hidden; background: #080c14; border: 1px solid rgba(185, 28, 44, 0.25); box-shadow: 0 6px 24px rgba(0, 0, 0, 0.6); max-width: 600px; margin: 0 auto;">
          <img id="exercisePreviewImg" src="assets/images/exercises/squat.png" alt="Target exercise posture guide" style="width: 100%; height: auto; border-radius: 8px; object-fit: contain; display: block; image-rendering: -webkit-optimize-contrast;">
        </div>
      </div>
    </div>

    <aside class="form-correction__panel" aria-label="Live analysis panel">
      <div class="metric-grid">
        <article class="metric-card">
          <span>Reps</span>
          <strong id="repCount">0</strong>
        </article>
        <article class="metric-card">
          <span>State</span>
          <strong id="exerciseState">Up</strong>
        </article>
        <article class="metric-card metric-card--wide">
          <span>Form Score</span>
          <strong><span id="formScore">0</span>/100</strong>
          <div class="score-meter" aria-hidden="true"><span id="scoreMeter"></span></div>
        </article>
      </div>

      <article class="feedback-panel">
        <h2>Live Feedback</h2>
        <div class="feedback-panel__primary" id="primaryFeedback">Start camera to begin analysis</div>
        <ul class="feedback-panel__list" id="feedbackList">
          <li>Stand where your full body is visible.</li>
          <li>Use side or three-quarter view for best angle detection.</li>
        </ul>
      </article>

      </article>
    </aside>
  </section>
</main>

<!-- MediaPipe: CDN with local fallbacks for offline/venue resilience -->
<script src="https://cdn.jsdelivr.net/npm/@mediapipe/pose/pose.js" crossorigin="anonymous"
  onerror="this.onerror=null;this.src='assets/js/vendor/pose.js';"></script>
<script src="https://cdn.jsdelivr.net/npm/@mediapipe/camera_utils/camera_utils.js" crossorigin="anonymous"
  onerror="this.onerror=null;this.src='assets/js/vendor/camera_utils.js';"></script>
<script src="https://cdn.jsdelivr.net/npm/@mediapipe/drawing_utils/drawing_utils.js" crossorigin="anonymous"
  onerror="this.onerror=null;this.src='assets/js/vendor/drawing_utils.js';"></script>

<!-- Secure Context + Browser Compatibility Check -->
<script>
(function() {
  const warnings = [];
  if (!window.isSecureContext) {
    warnings.push('⚠️ Insecure context detected (not HTTPS/localhost). Camera may be blocked by your browser.');
  }
  if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
    warnings.push('⚠️ Your browser does not support camera access. Use Chrome, Edge, or Firefox.');
  }
  if (warnings.length > 0) {
    const banner = document.createElement('div');
    banner.style.cssText = 'position:fixed;top:0;left:0;right:0;z-index:9999;padding:12px 20px;background:linear-gradient(135deg,rgba(255,100,0,0.95),rgba(200,50,0,0.95));color:#fff;font-size:0.85rem;font-family:Inter,sans-serif;text-align:center;line-height:1.5;box-shadow:0 2px 12px rgba(0,0,0,0.4);';
    banner.innerHTML = warnings.join('<br>') + '<br><small style="opacity:0.7">Use <code>localhost</code> or HTTPS for camera permissions.</small>';
    const closeBtn = document.createElement('button');
    closeBtn.textContent = '✕';
    closeBtn.style.cssText = 'position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:#fff;font-size:1.1rem;cursor:pointer;';
    closeBtn.onclick = function() { banner.remove(); };
    banner.appendChild(closeBtn);
    document.body.prepend(banner);
  }
})();
</script>

<script src="assets/js/form-correction.js"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
