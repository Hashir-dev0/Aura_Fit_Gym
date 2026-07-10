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
      </div>

      <div class="form-controls" aria-label="Session controls">
        <label class="form-controls__field" for="exerciseSelect">
          <span>Exercise</span>
          <select id="exerciseSelect">
            <option value="squat">Squat</option>
            <option value="pushup">Pushup</option>
            <option value="lunge">Lunges</option>
            <option value="plank">Plank</option>
            <option value="jumping-jack">Jumping Jacks</option>
          </select>
        </label>
        <button class="btn btn--primary" id="startCameraBtn" type="button">Turn Camera On</button>
        <button class="btn btn--outline" id="resetSessionBtn" type="button">Reset</button>
      </div>

      <div class="exercise-preview" style="margin-top: 24px; text-align: center; background: rgba(255, 255, 255, 0.02); padding: 16px; border-radius: 8px; border: 1px solid var(--border);">
        <h3 style="margin-top: 0; margin-bottom: 12px; font-size: 1.1rem; color: var(--accent);">Target Posture</h3>
        <img id="exercisePreviewImg" src="assets/images/exercises/squat.png" alt="Correct squat posture" style="max-width: 100%; height: auto; border-radius: 4px; max-height: 250px; object-fit: contain;">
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

      <article class="voice-coach-panel">
        <h2>IronBuddy Voice Coach</h2>
        <div class="voice-coach-panel__status" id="voiceCoachStatus">Voice coach ready</div>
        <div class="voice-coach-panel__response" id="voiceCoachResponse">Tell me your exercise, set, or goal.</div>
        <div class="voice-coach-panel__transcript" id="voiceCoachTranscript">Mic transcript appears here.</div>
        <div class="voice-coach-panel__actions">
          <button class="btn btn--primary btn--sm" id="voiceCoachBtn" type="button">Start Voice Coach</button>
          <button class="btn btn--outline btn--sm" id="voiceMuteBtn" type="button">Mute Voice</button>
        </div>
      </article>


    </aside>
  </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/@mediapipe/pose/pose.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/@mediapipe/camera_utils/camera_utils.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/@mediapipe/drawing_utils/drawing_utils.js" crossorigin="anonymous"></script>
<script src="assets/js/form-correction.js"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
