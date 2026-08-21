class FormCorrectionApp {
  constructor() {
    this.video = document.getElementById('inputVideo');
    this.canvas = document.getElementById('outputCanvas');
    this.ctx = this.canvas.getContext('2d');
    this.exerciseSelect = document.getElementById('exerciseSelect');
    this.startButton = document.getElementById('startCameraBtn');
    this.cameraToggleButton = document.getElementById('cameraToggleBtn');
    this.voiceToggleButton = document.getElementById('voiceToggleBtn');
    this.resetButton = document.getElementById('resetSessionBtn');
    this.fullscreenButton = document.getElementById('fullscreenBtn');



    this.ui = {
      reps: document.getElementById('repCount'),
      state: document.getElementById('exerciseState'),
      score: document.getElementById('formScore'),
      scoreMeter: document.getElementById('scoreMeter'),
      primaryFeedback: document.getElementById('primaryFeedback'),
      feedbackList: document.getElementById('feedbackList')
    };

    this.colors = {
      correct: '#10b981', // Emerald Green (Ergonomic Correct)
      wrong: '#ef4444',   // Coral Red (Ergonomic Correction Needed)
      neutral: '#38bdf8'  // Sky Blue Accent
    };

    this._prevLandmarks = null;
    this._smoothingAlpha = 0.6;
    this._angleBuffer = [];
    this._bufferSize = 5;
    this.isProcessingFrame = false;
    this.lastWarningAt = 0;

    this.isVoiceEnabled = true;
    this.lastSpeechTime = 0;
    this.lastSpokenText = '';

    this._lastScore = -1;
    this._lastMsgKey = '';
    this._lastAssistantMsg = '';
    this._lastFrameTime = 0;

    this.pose = null;
    this.camera = null;
    this.repCount = 0;
    this.currentState = 'up';
    this.lastRepAt = 0;
    this.lastExercise = this.exerciseSelect ? this.exerciseSelect.value : 'squat';
    this.isCameraRunning = false;
    this.isCameraChanging = false;
    this.bindEvents();
    this.resizeCanvas();
    this.updateCameraButtons(false);
    this.updatePreviewImage();
    this.setFeedback('Start camera to begin analysis', [
      'Stand where your full body is visible.',
      'Use side or three-quarter view for best angle detection.'
    ]);
  }

  // ─── Utility & Landmark Smoothing ──────────────────────────────────────

  smoothLandmarks(landmarks) {
    if (!landmarks) return null;
    if (!this._prevLandmarks || this._prevLandmarks.length !== landmarks.length) {
      this._prevLandmarks = landmarks.map((pt) => ({ ...pt }));
      return landmarks;
    }

    const alpha = this._smoothingAlpha;
    const smoothed = landmarks.map((pt, i) => {
      const prev = this._prevLandmarks[i];
      if (!prev || pt.visibility < 0.2) return { ...pt };
      return {
        x: prev.x * (1 - alpha) + pt.x * alpha,
        y: prev.y * (1 - alpha) + pt.y * alpha,
        z: (prev.z || 0) * (1 - alpha) + (pt.z || 0) * alpha,
        visibility: (prev.visibility || 1) * (1 - alpha) + (pt.visibility || 1) * alpha
      };
    });

    this._prevLandmarks = smoothed;
    return smoothed;
  }

  _smoothAngle(newVal) {
    if (!this._angleBuffer) this._angleBuffer = [];
    this._angleBuffer.push(newVal);
    const bufSize = this._bufferSize || 5;
    if (this._angleBuffer.length > bufSize) this._angleBuffer.shift();
    return Math.round(this._angleBuffer.reduce((s, v) => s + v, 0) / this._angleBuffer.length);
  }

  _resetBuffer() {
    this._angleBuffer = [];
  }

  // ─── Web Audio API Sound Synthesizer ───
  playTone(frequency, type, duration, slideToFreq = null) {
    try {
      const AudioContext = window.AudioContext || window.webkitAudioContext;
      if (!AudioContext) return;
      const ctx = new AudioContext();
      
      const osc = ctx.createOscillator();
      const gainNode = ctx.createGain();
      
      osc.type = type;
      osc.frequency.setValueAtTime(frequency, ctx.currentTime);
      if (slideToFreq) {
        osc.frequency.exponentialRampToValueAtTime(slideToFreq, ctx.currentTime + duration);
      }
      
      gainNode.gain.setValueAtTime(0.08, ctx.currentTime);
      gainNode.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + duration);
      
      osc.connect(gainNode);
      gainNode.connect(ctx.destination);
      
      osc.start();
      osc.stop(ctx.currentTime + duration);
    } catch (e) {
      console.warn('Web Audio playback blocked or failed:', e);
    }
  }

  playSuccessRepSound() {
    this.playTone(520, 'sine', 0.14, 880);
  }

  playWarningSound() {
    this.playTone(160, 'triangle', 0.35);
  }

  _minRepGap() {
    const gaps = {
      squat: 800,
      pushup: 700,
      lunge: 900,
      plank: 0,
      'jumping-jack': 500,
      'bicep-curl': 650,
      'shoulder-press': 700,
      deadlift: 900,
      'glute-bridge': 800,
      'high-knees': 400,
      crunch: 600,
      burpee: 900
    };
    return gaps[this.exerciseSelect ? this.exerciseSelect.value : 'squat'] ?? 700;
  }

  // ─── Web Speech Synthesis Voice Feedback ──────────────────────────────────

  speakVoiceFeedback(text) {
    if (!this.isVoiceEnabled || !('speechSynthesis' in window)) return;
    const now = Date.now();
    if (now - this.lastSpeechTime < 2500 || text === this.lastSpokenText) return;
    
    try {
      window.speechSynthesis.cancel();
      const utterance = new SpeechSynthesisUtterance(text);
      utterance.rate = 1.05;
      utterance.pitch = 1.0;
      utterance.volume = 0.9;
      this.lastSpeechTime = now;
      this.lastSpokenText = text;
      window.speechSynthesis.speak(utterance);
    } catch (e) {
      console.warn('Speech synthesis failed:', e);
    }
  }

  toggleVoiceFeedback() {
    this.isVoiceEnabled = !this.isVoiceEnabled;
    if (this.voiceToggleButton) {
      this.voiceToggleButton.textContent = this.isVoiceEnabled ? '🔊 Voice: On' : '🔇 Voice: Off';
    }
    if (!this.isVoiceEnabled && 'speechSynthesis' in window) {
      window.speechSynthesis.cancel();
    }
  }



  // ─── Events & Full Screen ──────────────────────────────────────────────────

  bindEvents() {
    this.startButton?.addEventListener('click', () => this.toggleCamera());
    this.cameraToggleButton?.addEventListener('click', () => this.toggleCamera());
    this.voiceToggleButton?.addEventListener('click', () => this.toggleVoiceFeedback());
    this.fullscreenButton?.addEventListener('click', () => this.toggleFullscreen());
    this.resetButton?.addEventListener('click', () => this.resetSession());
    this.exerciseSelect?.addEventListener('change', () => this.resetSession());
    window.addEventListener('resize', () => this.resizeCanvas());
    document.addEventListener('fullscreenchange', () => this.resizeCanvas());
  }

  toggleFullscreen() {
    const poseView = document.getElementById('poseView');
    if (!poseView) return;

    const isCurrentlyFullscreen = document.fullscreenElement || poseView.classList.contains('is-fullscreen');

    if (!isCurrentlyFullscreen) {
      if (poseView.requestFullscreen) {
        poseView.requestFullscreen().catch(() => poseView.classList.add('is-fullscreen'));
      } else {
        poseView.classList.add('is-fullscreen');
      }
      if (this.fullscreenButton) {
        const textSpan = this.fullscreenButton.querySelector('span');
        if (textSpan) textSpan.textContent = 'Exit Full Screen';
      }
    } else {
      if (document.exitFullscreen && document.fullscreenElement) {
        document.exitFullscreen().catch(() => {});
      }
      poseView.classList.remove('is-fullscreen');
      if (this.fullscreenButton) {
        const textSpan = this.fullscreenButton.querySelector('span');
        if (textSpan) textSpan.textContent = 'Full Screen';
      }
    }
    setTimeout(() => this.resizeCanvas(), 120);
  }



  // ─── Camera ──────────────────────────────────────────────────────────────

  async toggleCamera() {
    if (this.isCameraChanging) return;
    if (this.isCameraRunning) {
      this.stopCamera();
      return;
    }
    await this.startCamera();
  }

  async startCamera() {
    this.isCameraChanging = true;
    this.setCameraButtonsDisabled(true);
    if (this.cameraToggleButton) this.cameraToggleButton.textContent = 'Starting camera...';
    if (this.startButton) this.startButton.textContent = 'Starting camera...';

    try {
      // 1. Acquire raw webcam stream with constraint fallback
      if (!this.video.srcObject) {
        let stream;
        try {
          stream = await navigator.mediaDevices.getUserMedia({
            video: { width: { ideal: 1280 }, height: { ideal: 720 }, facingMode: 'user' }
          });
        } catch (constraintErr) {
          console.warn('Ideal resolution constraint failed, attempting default video:', constraintErr);
          stream = await navigator.mediaDevices.getUserMedia({ video: true });
        }
        this.video.srcObject = stream;
      }

      // 2. Wait until video metadata (videoWidth, videoHeight) is fully loaded
      await new Promise((resolve) => {
        if (this.video.readyState >= 1 && this.video.videoWidth > 0 && this.video.videoHeight > 0) {
          resolve();
        } else {
          this.video.onloadedmetadata = () => resolve();
        }
      });

      // 3. Play video stream and ensure readyState >= 2 (HAVE_CURRENT_DATA)
      await this.video.play().catch((err) => console.warn('Video play promise warning:', err));

      if (this.video.readyState < 2 || this.video.videoWidth === 0 || this.video.videoHeight === 0) {
        await new Promise((resolve) => {
          const checkReady = () => {
            if (this.video.readyState >= 2 && this.video.videoWidth > 0 && this.video.videoHeight > 0) {
              resolve();
            } else {
              setTimeout(checkReady, 40);
            }
          };
          checkReady();
        });
      }

      // 4. Initialize MediaPipe Pose without heavy segmentation
      const PoseClass = window.Pose || (typeof Pose !== 'undefined' ? Pose : null);
      if (PoseClass && !this.pose) {
        try {
          this.pose = new PoseClass({
            locateFile: (file) => `https://cdn.jsdelivr.net/npm/@mediapipe/pose/${file}`
          });
          this.pose.setOptions({
            modelComplexity: 1,
            smoothLandmarks: true,
            enableSegmentation: false,
            minDetectionConfidence: 0.5,
            minTrackingConfidence: 0.5
          });
          this.pose.onResults((results) => this.onPoseResults(results));
        } catch (poseErr) {
          console.warn('MediaPipe Pose instance warning:', poseErr);
        }
      }

      // 5. Start processing video frame loop safely
      this.isCameraRunning = true;
      this.processVideoFrame();

      this.resizeCanvas();
      this.updateCameraButtons(true);
      this.setFeedback('Tracking body landmarks', ['Move through a controlled full repetition.']);
    } catch (error) {
      console.error('Camera startup error:', error);
      this.isCameraRunning = false;
      this.updateCameraButtons(false);
      this.setFeedback('Unable to start camera', [
        error.message || 'Allow webcam permission in your browser settings.',
        'Make sure no other application is using your webcam.',
        'Use localhost or HTTPS so camera permissions are granted.'
      ]);
    } finally {
      this.isCameraChanging = false;
      this.setCameraButtonsDisabled(false);
    }
  }

  processVideoFrame() {
    if (!this.isCameraRunning) return;
    const now = Date.now();

    // Verify video element is active, playing, readyState >= 2, and dimensions > 0 before sending to MediaPipe
    const isVideoValid = 
      this.video &&
      this.video.readyState >= 2 &&
      !this.video.paused &&
      !this.video.ended &&
      this.video.videoWidth > 0 &&
      this.video.videoHeight > 0;

    if (this.pose && isVideoValid && !this.isProcessingFrame && (now - this._lastFrameTime >= 28)) {
      this._lastFrameTime = now;
      this.isProcessingFrame = true;
      try {
        this.pose.send({ image: this.video })
          .catch((e) => {
            console.warn('Pose send frame warning:', e);
            this.isProcessingFrame = false;
          })
          .finally(() => {
            this.isProcessingFrame = false;
          });
      } catch (err) {
        console.warn('Pose frame exception:', err);
        this.isProcessingFrame = false;
      }
    }
    requestAnimationFrame(() => this.processVideoFrame());
  }

  stopCamera() {
    this.isCameraRunning = false;
    if (this.video && this.video.srcObject) {
      this.video.srcObject.getTracks().forEach((t) => t.stop());
      this.video.srcObject = null;
    }
    this.camera = null;
    this.updateCameraButtons(false);
    this.clearCanvas();
    this.setFeedback('Camera turned off', ['Turn Camera On when you are ready to continue.']);
  }

  updateCameraButtons(isRunning) {
    const label = isRunning ? 'Turn Camera Off' : 'Turn Camera On';
    if (this.cameraToggleButton) this.cameraToggleButton.textContent = label;
    if (this.startButton) this.startButton.textContent = label;
  }

  setCameraButtonsDisabled(isDisabled) {
    if (this.cameraToggleButton) this.cameraToggleButton.disabled = isDisabled;
    if (this.startButton) this.startButton.disabled = isDisabled;
  }

  // ─── Session ─────────────────────────────────────────────────────────────

  resetSession() {
    this.repCount = 0;
    this.currentState = 'up';
    this.lastRepAt = 0;
    this.lastExercise = this.exerciseSelect ? this.exerciseSelect.value : 'squat';
    this._lastPreviewEx = null;
    this._resetBuffer();
    if (this.ui.reps) this.ui.reps.textContent = '0';
    if (this.ui.state) this.ui.state.textContent = 'Up';
    this.updateScore(0);
    this.setFeedback('Session reset', ['Begin with a steady starting position.']);
    this.updatePreviewImage();
  }

  updatePreviewImage() {
    const previewImg = document.getElementById('exercisePreviewImg');
    if (!previewImg || !this.exerciseSelect) return;

    const val = this.exerciseSelect.value;
    if (val === this._lastPreviewEx) return;
    this._lastPreviewEx = val;

    previewImg.onerror = () => {
      previewImg.onerror = null;
      previewImg.src = 'assets/images/exercises/squat.png';
    };
    previewImg.src = `assets/images/exercises/${val}.png`;
  }

  // ─── Precise Coordinate Bounds & Canvas Scaling ────────────────────────────

  getRenderedVideoBounds() {
    const containerWidth = this._cachedWidth || (this.canvas ? this.canvas.clientWidth : 800) || 800;
    const containerHeight = this._cachedHeight || (this.canvas ? this.canvas.clientHeight : 500) || 500;
    const videoWidth = (this.video && this.video.videoWidth) ? this.video.videoWidth : 1280;
    const videoHeight = (this.video && this.video.videoHeight) ? this.video.videoHeight : 720;

    const containerRatio = containerWidth / containerHeight;
    const videoRatio = videoWidth / videoHeight;

    let renderWidth, renderHeight, offsetX, offsetY;

    if (containerRatio > videoRatio) {
      renderHeight = containerHeight;
      renderWidth = containerHeight * videoRatio;
      offsetX = (containerWidth - renderWidth) / 2;
      offsetY = 0;
    } else {
      renderWidth = containerWidth;
      renderHeight = containerWidth / videoRatio;
      offsetX = 0;
      offsetY = (containerHeight - renderHeight) / 2;
    }

    return { renderWidth, renderHeight, offsetX, offsetY, containerWidth, containerHeight };
  }

  resizeCanvas() {
    if (!this.canvas) return;
    const rect = this.canvas.getBoundingClientRect();
    const dpr = window.devicePixelRatio || 1;
    this._cachedWidth = Math.max(1, Math.round(rect.width));
    this._cachedHeight = Math.max(1, Math.round(rect.height));
    this.canvas.width = Math.round(this._cachedWidth * dpr);
    this.canvas.height = Math.round(this._cachedHeight * dpr);
    this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  }

  clearCanvas() {
    this.resizeCanvas();
    const bounds = this.getRenderedVideoBounds();
    this.ctx.clearRect(0, 0, bounds.containerWidth, bounds.containerHeight);
  }

  // ─── Pose Processing ─────────────────────────────────────────────────────

  onPoseResults(results) {
    if (!this.isCameraRunning) return;

    const bounds = this.getRenderedVideoBounds();
    this.ctx.clearRect(0, 0, bounds.containerWidth, bounds.containerHeight);

    if (!results.poseLandmarks) {
      this._prevLandmarks = null;
      this.updateScore(0);
      this.setFeedback('Step into frame', ['Make sure hips, shoulders, knees, and ankles are visible.']);
      return;
    }

    const landmarks = this.smoothLandmarks(results.poseLandmarks);
    const metrics = this.calculateMetrics(landmarks);

    // ── Off-axis body rotation detection ──
    const lShoulder = landmarks[11];
    const rShoulder = landmarks[12];
    if (lShoulder && rShoulder) {
      const zDiff = Math.abs((lShoulder.z || 0) - (rShoulder.z || 0));
      if (zDiff > 0.25) {
        this.updateScore(0);
        this.setFeedback('Body angle too extreme', [
          'Face the camera more squarely for accurate tracking.',
          'Use a side view for squats/lunges or front view for jumping jacks.'
        ]);
        this.drawSkeleton(landmarks, metrics, bounds);
        this.drawHudOverlay(bounds, metrics);
        return;
      }
    }

    this.drawSkeleton(landmarks, metrics, bounds);
    this.drawHudOverlay(bounds, metrics);

    if (this.exerciseSelect && this.exerciseSelect.value !== this.lastExercise) this.resetSession();

    this.analyzeCurrentExercise(metrics);
  }

  // ─── High-Tech Neon Vision HUD Skeleton Renderer ───────────────────────────

  drawSkeleton(landmarks, metrics, bounds) {
    const statusMap = this.getJointStatusMap(metrics);
    this.ctx.save();

    const mapPt = (lmPt) => {
      if (!lmPt) return null;
      return {
        x: bounds.offsetX + lmPt.x * bounds.renderWidth,
        y: bounds.offsetY + lmPt.y * bounds.renderHeight,
        visibility: lmPt.visibility !== undefined ? lmPt.visibility : 1
      };
    };

    // 1. Draw connecting bones (Electric neon glowing laser lines)
    statusMap.segments.forEach((seg) => {
      const ptA = mapPt(landmarks[seg.from]);
      const ptB = mapPt(landmarks[seg.to]);
      this.drawSegment(ptA, ptB, seg.color);
    });

    // 2. Draw power joint nodes
    Object.entries(statusMap.joints).forEach(([index, color]) => {
      const pt = mapPt(landmarks[Number(index)]);
      this.drawJoint(pt, color);
    });

    // 3. Draw real-time joint angle badge labels
    const lm = PoseLandmarkIndex;
    const ex = this.exerciseSelect ? this.exerciseSelect.value : 'squat';
    const correctColor = this.colors.correct;

    if (ex === 'squat') {
      this.drawAngleBadge(mapPt(landmarks[lm.LEFT_KNEE]), metrics.leftKnee, correctColor);
      this.drawAngleBadge(mapPt(landmarks[lm.RIGHT_KNEE]), metrics.rightKnee, correctColor);
      this.drawAngleBadge(mapPt(landmarks[lm.LEFT_HIP]), metrics.torsoAngle, correctColor);
    } else if (ex === 'pushup') {
      this.drawAngleBadge(mapPt(landmarks[lm.LEFT_ELBOW]), metrics.leftElbow, correctColor);
      this.drawAngleBadge(mapPt(landmarks[lm.RIGHT_ELBOW]), metrics.rightElbow, correctColor);
      this.drawAngleBadge(mapPt(landmarks[lm.LEFT_SHOULDER]), metrics.leftShoulder, correctColor);
    } else if (ex === 'bicep-curl') {
      this.drawAngleBadge(mapPt(landmarks[lm.LEFT_ELBOW]), metrics.leftElbow, correctColor);
      this.drawAngleBadge(mapPt(landmarks[lm.RIGHT_ELBOW]), metrics.rightElbow, correctColor);
    } else if (ex === 'shoulder-press') {
      this.drawAngleBadge(mapPt(landmarks[lm.LEFT_ELBOW]), metrics.leftElbow, correctColor);
      this.drawAngleBadge(mapPt(landmarks[lm.RIGHT_ELBOW]), metrics.rightElbow, correctColor);
      this.drawAngleBadge(mapPt(landmarks[lm.LEFT_SHOULDER]), metrics.leftShoulder, correctColor);
    } else if (ex === 'deadlift') {
      this.drawAngleBadge(mapPt(landmarks[lm.LEFT_HIP]), metrics.torsoAngle, correctColor);
      this.drawAngleBadge(mapPt(landmarks[lm.LEFT_KNEE]), metrics.leftKnee, correctColor);
    } else if (ex === 'glute-bridge') {
      this.drawAngleBadge(mapPt(landmarks[lm.LEFT_HIP]), metrics.torsoAngle, correctColor);
      this.drawAngleBadge(mapPt(landmarks[lm.LEFT_KNEE]), metrics.leftKnee, correctColor);
    } else if (ex === 'high-knees') {
      this.drawAngleBadge(mapPt(landmarks[lm.LEFT_KNEE]), metrics.leftKnee, correctColor);
      this.drawAngleBadge(mapPt(landmarks[lm.RIGHT_KNEE]), metrics.rightKnee, correctColor);
    } else if (ex === 'crunch') {
      this.drawAngleBadge(mapPt(landmarks[lm.LEFT_HIP]), metrics.torsoAngle, correctColor);
    } else if (ex === 'burpee') {
      this.drawAngleBadge(mapPt(landmarks[lm.LEFT_ELBOW]), metrics.leftElbow, correctColor);
      this.drawAngleBadge(mapPt(landmarks[lm.LEFT_KNEE]), metrics.leftKnee, correctColor);
    } else if (ex === 'lunge') {
      this.drawAngleBadge(mapPt(landmarks[lm.LEFT_KNEE]), metrics.leftKnee, correctColor);
      this.drawAngleBadge(mapPt(landmarks[lm.RIGHT_KNEE]), metrics.rightKnee, correctColor);
    } else if (ex === 'plank') {
      this.drawAngleBadge(mapPt(landmarks[lm.LEFT_HIP]), metrics.torsoAngle, correctColor);
      this.drawAngleBadge(mapPt(landmarks[lm.LEFT_KNEE]), metrics.leftKnee, correctColor);
    } else if (ex === 'jumping-jack') {
      this.drawAngleBadge(mapPt(landmarks[lm.LEFT_SHOULDER]), metrics.leftShoulder, correctColor);
      this.drawAngleBadge(mapPt(landmarks[lm.RIGHT_SHOULDER]), metrics.rightShoulder, correctColor);
    }

    this.ctx.restore();
  }

  drawSegment(ptA, ptB, color) {
    if (!ptA || !ptB || ptA.visibility < 0.35 || ptB.visibility < 0.35) return;
    this.ctx.save();

    // Primary anatomical stroke line (crisp & clean, no heavy artificial blur)
    this.ctx.beginPath();
    this.ctx.moveTo(ptA.x, ptA.y);
    this.ctx.lineTo(ptB.x, ptB.y);
    this.ctx.strokeStyle = color;
    this.ctx.lineWidth = 3.5;
    this.ctx.lineCap = 'round';
    this.ctx.lineJoin = 'round';
    this.ctx.globalAlpha = 0.88;
    this.ctx.stroke();

    // High-contrast inner core line for human-engineered precision
    this.ctx.beginPath();
    this.ctx.moveTo(ptA.x, ptA.y);
    this.ctx.lineTo(ptB.x, ptB.y);
    this.ctx.strokeStyle = '#ffffff';
    this.ctx.lineWidth = 1.2;
    this.ctx.lineCap = 'round';
    this.ctx.globalAlpha = 0.95;
    this.ctx.stroke();

    this.ctx.restore();
  }

  drawJoint(pt, color) {
    if (!pt || pt.visibility < 0.35) return;
    this.ctx.save();

    // Clean ergonomic joint circle
    this.ctx.beginPath();
    this.ctx.arc(pt.x, pt.y, 5.5, 0, Math.PI * 2);
    this.ctx.fillStyle = color;
    this.ctx.globalAlpha = 0.9;
    this.ctx.fill();

    // Inner white node center
    this.ctx.beginPath();
    this.ctx.arc(pt.x, pt.y, 2.2, 0, Math.PI * 2);
    this.ctx.fillStyle = '#ffffff';
    this.ctx.globalAlpha = 1.0;
    this.ctx.fill();

    this.ctx.restore();
  }

  drawAngleBadge(pt, angleVal, color) {
    if (!pt || pt.visibility < 0.35) return;
    this.ctx.save();
    const text = `${Math.round(angleVal)}°`;
    this.ctx.font = '600 12px Inter, system-ui, -apple-system, sans-serif';
    const textWidth = this.ctx.measureText(text).width;
    const paddingX = 8;
    const boxW = textWidth + paddingX * 2;
    const boxH = 20;
    const bx = pt.x - boxW / 2;
    const by = pt.y - 18;

    // Flip horizontal transform for badge box & text so text remains unmirrored and readable
    this.ctx.translate(pt.x, by - boxH / 2);
    this.ctx.scale(-1, 1);
    this.ctx.translate(-pt.x, -(by - boxH / 2));

    // Dark glassmorphism pill box with crisp border
    this.ctx.beginPath();
    if (typeof this.ctx.roundRect === 'function') {
      this.ctx.roundRect(bx, by - boxH + 4, boxW, boxH, 4);
    } else {
      this.ctx.rect(bx, by - boxH + 4, boxW, boxH);
    }
    this.ctx.fillStyle = 'rgba(15, 23, 42, 0.88)';
    this.ctx.strokeStyle = color;
    this.ctx.lineWidth = 1.2;
    this.ctx.fill();
    this.ctx.stroke();

    // Crisp text
    this.ctx.fillStyle = '#ffffff';
    this.ctx.textAlign = 'center';
    this.ctx.fillText(text, pt.x, by - 2);
    this.ctx.restore();
  }

  drawHudOverlay(bounds) {
    this.ctx.save();
    const w = bounds.containerWidth;
    const h = bounds.containerHeight;
    const margin = 20;
    const len = 20;

    this.ctx.strokeStyle = 'rgba(255, 255, 255, 0.25)';
    this.ctx.lineWidth = 1.5;

    // Top-Left corner bracket
    this.ctx.beginPath();
    this.ctx.moveTo(margin, margin + len);
    this.ctx.lineTo(margin, margin);
    this.ctx.lineTo(margin + len, margin);
    this.ctx.stroke();

    // Bottom-Left corner bracket
    this.ctx.beginPath();
    this.ctx.moveTo(margin, h - margin - len);
    this.ctx.lineTo(margin, h - margin);
    this.ctx.lineTo(margin + len, h - margin);
    this.ctx.stroke();

    // Bottom-Right corner bracket
    this.ctx.beginPath();
    this.ctx.moveTo(w - margin - len, h - margin);
    this.ctx.lineTo(w - margin, h - margin);
    this.ctx.lineTo(w - margin, h - margin - len);
    this.ctx.stroke();

    // Top-Right corner bracket
    this.ctx.beginPath();
    this.ctx.moveTo(w - margin - len, margin);
    this.ctx.lineTo(w - margin, margin);
    this.ctx.lineTo(w - margin, margin + len);
    this.ctx.stroke();

    this.ctx.restore();
  }

  getJointStatusMap(metrics) {
    switch (this.exerciseSelect ? this.exerciseSelect.value : 'squat') {
      case 'pushup':
      case 'bicep-curl':
      case 'shoulder-press': return this.getPushupJointStatusMap(metrics);
      case 'lunge':
      case 'glute-bridge':   return this.getLungeJointStatusMap(metrics);
      case 'plank':
      case 'crunch':         return this.getPlankJointStatusMap(metrics);
      case 'jumping-jack':   return this.getJumpingJackJointStatusMap(metrics);
      case 'deadlift':
      case 'high-knees':
      case 'burpee':
      case 'squat':
      default:               return this.getSquatJointStatusMap(metrics);
    }
  }

  getSquatJointStatusMap(metrics) {
    const lm = PoseLandmarkIndex;
    const joints = {}, segments = [];
    const lk = this.statusColor(metrics.kneeAligned);
    const rk = this.statusColor(metrics.kneeAligned);
    const back = this.statusColor(metrics.torsoAngle <= 30);
    const hip = this.statusColor(metrics.kneeAligned);
    const ankle = this.statusColor(metrics.leftAnkle >= 50 && metrics.leftAnkle <= 130 && metrics.rightAnkle >= 50 && metrics.rightAnkle <= 130);

    this.addSegment(segments, lm.LEFT_SHOULDER,  lm.LEFT_HIP,        back);
    this.addSegment(segments, lm.RIGHT_SHOULDER, lm.RIGHT_HIP,       back);
    this.addSegment(segments, lm.LEFT_SHOULDER,  lm.RIGHT_SHOULDER,  back);
    this.addSegment(segments, lm.LEFT_HIP,       lm.RIGHT_HIP,       hip);
    this.addSegment(segments, lm.LEFT_HIP,       lm.LEFT_KNEE,       hip);
    this.addSegment(segments, lm.RIGHT_HIP,      lm.RIGHT_KNEE,      hip);
    this.addSegment(segments, lm.LEFT_KNEE,      lm.LEFT_ANKLE,      lk);
    this.addSegment(segments, lm.RIGHT_KNEE,     lm.RIGHT_ANKLE,     rk);
    this.addSegment(segments, lm.LEFT_ANKLE,     lm.LEFT_HEEL,       ankle);
    this.addSegment(segments, lm.RIGHT_ANKLE,    lm.RIGHT_HEEL,      ankle);
    this.addSegment(segments, lm.LEFT_ANKLE,     lm.LEFT_FOOT_INDEX, ankle);
    this.addSegment(segments, lm.RIGHT_ANKLE,    lm.RIGHT_FOOT_INDEX,ankle);
    this.setJoint(joints, lm.LEFT_KNEE,       lk);
    this.setJoint(joints, lm.RIGHT_KNEE,      rk);
    this.setJoint(joints, lm.LEFT_SHOULDER,   back);
    this.setJoint(joints, lm.RIGHT_SHOULDER,  back);
    this.setJoint(joints, lm.LEFT_HIP,        hip);
    this.setJoint(joints, lm.RIGHT_HIP,       hip);
    this.setJoint(joints, lm.LEFT_ANKLE,      ankle);
    this.setJoint(joints, lm.RIGHT_ANKLE,     ankle);
    return { joints, segments };
  }

  getPushupJointStatusMap(metrics) {
    const lm = PoseLandmarkIndex;
    const joints = {}, segments = [];
    const le = this.statusColor(metrics.leftElbow <= 100 || metrics.leftElbow >= 150);
    const re = this.statusColor(metrics.rightElbow <= 100 || metrics.rightElbow >= 150);
    const back = this.statusColor(metrics.bodyLineStable);
    const ls = this.statusColor(metrics.leftShoulder >= 35 && metrics.leftShoulder <= 115 && metrics.shouldersLevel);
    const rs = this.statusColor(metrics.rightShoulder >= 35 && metrics.rightShoulder <= 115 && metrics.shouldersLevel);
    const hip = this.statusColor(metrics.bodyLineStable);

    this.addSegment(segments, lm.LEFT_SHOULDER,  lm.LEFT_ELBOW,      ls);
    this.addSegment(segments, lm.RIGHT_SHOULDER, lm.RIGHT_ELBOW,     rs);
    this.addSegment(segments, lm.LEFT_ELBOW,     lm.LEFT_WRIST,      le);
    this.addSegment(segments, lm.RIGHT_ELBOW,    lm.RIGHT_WRIST,     re);
    this.addSegment(segments, lm.LEFT_SHOULDER,  lm.RIGHT_SHOULDER,  back);
    this.addSegment(segments, lm.LEFT_SHOULDER,  lm.LEFT_HIP,        back);
    this.addSegment(segments, lm.RIGHT_SHOULDER, lm.RIGHT_HIP,       back);
    this.addSegment(segments, lm.LEFT_HIP,       lm.RIGHT_HIP,       hip);
    this.addSegment(segments, lm.LEFT_HIP,       lm.LEFT_KNEE,       hip);
    this.addSegment(segments, lm.RIGHT_HIP,      lm.RIGHT_KNEE,      hip);
    this.setJoint(joints, lm.LEFT_ELBOW,     le);
    this.setJoint(joints, lm.RIGHT_ELBOW,    re);
    this.setJoint(joints, lm.LEFT_SHOULDER,  ls);
    this.setJoint(joints, lm.RIGHT_SHOULDER, rs);
    this.setJoint(joints, lm.LEFT_HIP,       hip);
    this.setJoint(joints, lm.RIGHT_HIP,      hip);
    this.setJoint(joints, lm.LEFT_WRIST,     le);
    this.setJoint(joints, lm.RIGHT_WRIST,    re);
    return { joints, segments };
  }

  getLungeJointStatusMap(metrics) {
    const lm = PoseLandmarkIndex;
    const joints = {}, segments = [];
    const lk = this.statusColor(metrics.leftKnee <= 115 || metrics.leftKnee >= 155);
    const rk = this.statusColor(metrics.rightKnee <= 115 || metrics.rightKnee >= 155);
    const back = this.statusColor(metrics.torsoAngle <= 30);
    const hip = this.statusColor(metrics.lowestKnee <= 120);
    const ankle = this.statusColor(metrics.leftAnkle >= 50 && metrics.leftAnkle <= 130 && metrics.rightAnkle >= 50 && metrics.rightAnkle <= 130);

    this.addSegment(segments, lm.LEFT_SHOULDER,  lm.LEFT_HIP,        back);
    this.addSegment(segments, lm.RIGHT_SHOULDER, lm.RIGHT_HIP,       back);
    this.addSegment(segments, lm.LEFT_SHOULDER,  lm.RIGHT_SHOULDER,  back);
    this.addSegment(segments, lm.LEFT_HIP,       lm.RIGHT_HIP,       hip);
    this.addSegment(segments, lm.LEFT_HIP,       lm.LEFT_KNEE,       hip);
    this.addSegment(segments, lm.RIGHT_HIP,      lm.RIGHT_KNEE,      hip);
    this.addSegment(segments, lm.LEFT_KNEE,      lm.LEFT_ANKLE,      lk);
    this.addSegment(segments, lm.RIGHT_KNEE,     lm.RIGHT_ANKLE,     rk);
    this.addSegment(segments, lm.LEFT_ANKLE,     lm.LEFT_FOOT_INDEX, ankle);
    this.addSegment(segments, lm.RIGHT_ANKLE,    lm.RIGHT_FOOT_INDEX,ankle);
    this.setJoint(joints, lm.LEFT_KNEE,      lk);
    this.setJoint(joints, lm.RIGHT_KNEE,     rk);
    this.setJoint(joints, lm.LEFT_SHOULDER,  back);
    this.setJoint(joints, lm.RIGHT_SHOULDER, back);
    this.setJoint(joints, lm.LEFT_HIP,       hip);
    this.setJoint(joints, lm.RIGHT_HIP,      hip);
    this.setJoint(joints, lm.LEFT_ANKLE,     ankle);
    this.setJoint(joints, lm.RIGHT_ANKLE,    ankle);
    return { joints, segments };
  }

  getPlankJointStatusMap(metrics) {
    const lm = PoseLandmarkIndex;
    const joints = {}, segments = [];
    const body = this.statusColor(metrics.bodyLineStable && metrics.torsoAngle <= 24);
    const sh = this.statusColor(metrics.leftShoulder >= 45 && metrics.leftShoulder <= 125 && metrics.rightShoulder >= 45 && metrics.rightShoulder <= 125);
    const hip = this.statusColor(metrics.bodyLineStable);
    const leg = this.statusColor(metrics.avgKnee >= 145);

    this.addSegment(segments, lm.LEFT_SHOULDER,  lm.RIGHT_SHOULDER,  body);
    this.addSegment(segments, lm.LEFT_SHOULDER,  lm.LEFT_HIP,        body);
    this.addSegment(segments, lm.RIGHT_SHOULDER, lm.RIGHT_HIP,       body);
    this.addSegment(segments, lm.LEFT_SHOULDER,  lm.LEFT_ELBOW,      sh);
    this.addSegment(segments, lm.RIGHT_SHOULDER, lm.RIGHT_ELBOW,     sh);
    this.addSegment(segments, lm.LEFT_ELBOW,     lm.LEFT_WRIST,      sh);
    this.addSegment(segments, lm.RIGHT_ELBOW,    lm.RIGHT_WRIST,     sh);
    this.addSegment(segments, lm.LEFT_HIP,       lm.RIGHT_HIP,       hip);
    this.addSegment(segments, lm.LEFT_HIP,       lm.LEFT_KNEE,       hip);
    this.addSegment(segments, lm.RIGHT_HIP,      lm.RIGHT_KNEE,      hip);
    this.addSegment(segments, lm.LEFT_KNEE,      lm.LEFT_ANKLE,      leg);
    this.addSegment(segments, lm.RIGHT_KNEE,     lm.RIGHT_ANKLE,     leg);
    [lm.LEFT_SHOULDER, lm.RIGHT_SHOULDER, lm.LEFT_ELBOW, lm.RIGHT_ELBOW, lm.LEFT_WRIST, lm.RIGHT_WRIST].forEach((j) => this.setJoint(joints, j, sh));
    this.setJoint(joints, lm.LEFT_HIP,    hip);
    this.setJoint(joints, lm.RIGHT_HIP,   hip);
    this.setJoint(joints, lm.LEFT_KNEE,   leg);
    this.setJoint(joints, lm.RIGHT_KNEE,  leg);
    this.setJoint(joints, lm.LEFT_ANKLE,  leg);
    this.setJoint(joints, lm.RIGHT_ANKLE, leg);
    return { joints, segments };
  }

  getJumpingJackJointStatusMap(metrics) {
    const lm = PoseLandmarkIndex;
    const joints = {}, segments = [];
    const arms = this.statusColor(metrics.armsOverhead || !metrics.feetOpen);
    const legs = this.statusColor(metrics.feetOpen || !metrics.armsOverhead);
    const body = this.statusColor(metrics.torsoAngle <= 22);

    this.addSegment(segments, lm.LEFT_SHOULDER,  lm.LEFT_ELBOW,      arms);
    this.addSegment(segments, lm.RIGHT_SHOULDER, lm.RIGHT_ELBOW,     arms);
    this.addSegment(segments, lm.LEFT_ELBOW,     lm.LEFT_WRIST,      arms);
    this.addSegment(segments, lm.RIGHT_ELBOW,    lm.RIGHT_WRIST,     arms);
    this.addSegment(segments, lm.LEFT_SHOULDER,  lm.RIGHT_SHOULDER,  body);
    this.addSegment(segments, lm.LEFT_SHOULDER,  lm.LEFT_HIP,        body);
    this.addSegment(segments, lm.RIGHT_SHOULDER, lm.RIGHT_HIP,       body);
    this.addSegment(segments, lm.LEFT_HIP,       lm.RIGHT_HIP,       body);
    this.addSegment(segments, lm.LEFT_HIP,       lm.LEFT_KNEE,       legs);
    this.addSegment(segments, lm.RIGHT_HIP,      lm.RIGHT_KNEE,      legs);
    this.addSegment(segments, lm.LEFT_KNEE,      lm.LEFT_ANKLE,      legs);
    this.addSegment(segments, lm.RIGHT_KNEE,     lm.RIGHT_ANKLE,     legs);
    [lm.LEFT_SHOULDER, lm.RIGHT_SHOULDER, lm.LEFT_ELBOW, lm.RIGHT_ELBOW, lm.LEFT_WRIST, lm.RIGHT_WRIST].forEach((j) => this.setJoint(joints, j, arms));
    [lm.LEFT_HIP, lm.RIGHT_HIP].forEach((j) => this.setJoint(joints, j, body));
    [lm.LEFT_KNEE, lm.RIGHT_KNEE, lm.LEFT_ANKLE, lm.RIGHT_ANKLE].forEach((j) => this.setJoint(joints, j, legs));
    return { joints, segments };
  }

  statusColor(isCorrect) {
    return isCorrect ? this.colors.correct : this.colors.wrong;
  }

  addSegment(segments, from, to, color) {
    segments.push({ from, to, color });
  }

  setJoint(joints, index, color) {
    const existing = joints[index];
    joints[index] = existing === this.colors.wrong ? existing : color;
  }

  // ─── Metrics Calculation ──────────────────────────────────────────────────

  calculateMetrics(landmarks) {
    if (!landmarks) return this.emptyMetrics();
    const lm = PoseLandmarkIndex;

    const getLm = (index) => landmarks[index] || { x: 0, y: 0, z: 0, visibility: 0 };

    const leftKnee      = this.calculateAngle(getLm(lm.LEFT_HIP),      getLm(lm.LEFT_KNEE),   getLm(lm.LEFT_ANKLE));
    const rightKnee     = this.calculateAngle(getLm(lm.RIGHT_HIP),     getLm(lm.RIGHT_KNEE),  getLm(lm.RIGHT_ANKLE));
    const leftElbow     = this.calculateAngle(getLm(lm.LEFT_SHOULDER),  getLm(lm.LEFT_ELBOW),  getLm(lm.LEFT_WRIST));
    const rightElbow    = this.calculateAngle(getLm(lm.RIGHT_SHOULDER), getLm(lm.RIGHT_ELBOW), getLm(lm.RIGHT_WRIST));
    const leftAnkle     = this.calculateAngle(getLm(lm.LEFT_KNEE),      getLm(lm.LEFT_ANKLE),  getLm(lm.LEFT_FOOT_INDEX));
    const rightAnkle    = this.calculateAngle(getLm(lm.RIGHT_KNEE),     getLm(lm.RIGHT_ANKLE), getLm(lm.RIGHT_FOOT_INDEX));
    const leftShoulder  = this.calculateAngle(getLm(lm.LEFT_ELBOW),     getLm(lm.LEFT_SHOULDER), getLm(lm.LEFT_HIP));
    const rightShoulder = this.calculateAngle(getLm(lm.RIGHT_ELBOW),    getLm(lm.RIGHT_SHOULDER), getLm(lm.RIGHT_HIP));

    const leftShoulderPt  = getLm(lm.LEFT_SHOULDER);
    const rightShoulderPt = getLm(lm.RIGHT_SHOULDER);
    const leftHip         = getLm(lm.LEFT_HIP);
    const rightHip        = getLm(lm.RIGHT_HIP);
    const leftKneePt      = getLm(lm.LEFT_KNEE);
    const rightKneePt     = getLm(lm.RIGHT_KNEE);
    const leftAnklePt     = getLm(lm.LEFT_ANKLE);
    const rightAnklePt    = getLm(lm.RIGHT_ANKLE);
    const leftWrist       = getLm(lm.LEFT_WRIST);
    const rightWrist      = getLm(lm.RIGHT_WRIST);

    const shoulderMid  = this.midpoint(leftShoulderPt, rightShoulderPt);
    const hipMid       = this.midpoint(leftHip, rightHip);
    const ankleMid     = this.midpoint(leftAnklePt, rightAnklePt);
    const wristMid     = this.midpoint(leftWrist, rightWrist);
    const kneeGap      = Math.abs(leftKneePt.x - rightKneePt.x);
    const ankleGap     = Math.abs(leftAnklePt.x - rightAnklePt.x);
    const shoulderGap  = Math.abs(leftShoulderPt.x - rightShoulderPt.x);
    const bodyLineStable = Math.abs(shoulderMid.y - hipMid.y) < 0.16;
    const armsOverhead   = leftWrist.y < leftShoulderPt.y - 0.05 && rightWrist.y < rightShoulderPt.y - 0.05;
    const feetOpen       = ankleGap > shoulderGap * 1.12;

    return {
      leftKnee, rightKnee,
      avgKnee: (leftKnee + rightKnee) / 2,
      leftElbow, rightElbow,
      avgElbow: (leftElbow + rightElbow) / 2,
      leftAnkle, rightAnkle,
      leftShoulder, rightShoulder,
      lowestKnee: Math.min(leftKnee, rightKnee),
      highestKnee: Math.max(leftKnee, rightKnee),
      torsoAngle: this.calculateTorsoAngle(shoulderMid, hipMid),
      hipY: hipMid.y,
      shoulderY: shoulderMid.y,
      wristY: wristMid.y,
      ankleY: ankleMid.y,
      kneeGap, ankleGap, shoulderGap,
      kneeAligned: kneeGap >= ankleGap * 0.55 && kneeGap <= ankleGap * 1.45,
      bodyLineStable,
      shouldersLevel: Math.abs(leftShoulderPt.y - rightShoulderPt.y) < 0.12,
      armsOverhead, feetOpen,
      visibility: this.averageVisibility([
        leftShoulderPt, rightShoulderPt, leftHip, rightHip,
        leftKneePt, rightKneePt, leftAnklePt, rightAnklePt
      ])
    };
  }

  emptyMetrics() {
    return {
      leftKnee: 0, rightKnee: 0, avgKnee: 0,
      leftElbow: 0, rightElbow: 0, avgElbow: 0,
      leftAnkle: 0, rightAnkle: 0, leftShoulder: 0, rightShoulder: 0,
      lowestKnee: 0, highestKnee: 0, torsoAngle: 0,
      hipY: 0, shoulderY: 0, wristY: 0, ankleY: 0,
      kneeGap: 0, ankleGap: 0, shoulderGap: 0, kneeAligned: true,
      bodyLineStable: true, shouldersLevel: true,
      armsOverhead: false, feetOpen: false, visibility: 0
    };
  }

  calculateAngle(a, b, c) {
    if (!a || !b || !c) return 0;
    const ab = { x: a.x - b.x, y: a.y - b.y };
    const cb = { x: c.x - b.x, y: c.y - b.y };
    const dot = ab.x * cb.x + ab.y * cb.y;
    const magAB = Math.hypot(ab.x, ab.y);
    const magCB = Math.hypot(cb.x, cb.y);
    if (!magAB || !magCB) return 0;
    const cosine = Math.min(1, Math.max(-1, dot / (magAB * magCB)));
    return Math.round(Math.acos(cosine) * 180 / Math.PI);
  }

  calculateTorsoAngle(shoulderMid, hipMid) {
    if (!shoulderMid || !hipMid) return 90;
    const dx = Math.abs(shoulderMid.x - hipMid.x);
    const dy = Math.abs(shoulderMid.y - hipMid.y);
    if (!dy) return 90;
    return Math.round(Math.atan(dx / dy) * 180 / Math.PI);
  }

  midpoint(a, b) {
    if (!a || !b) return { x: 0, y: 0, z: 0, visibility: 0 };
    return {
      x: (a.x + b.x) / 2,
      y: (a.y + b.y) / 2,
      z: ((a.z || 0) + (b.z || 0)) / 2,
      visibility: ((a.visibility !== undefined ? a.visibility : 1) + (b.visibility !== undefined ? b.visibility : 1)) / 2
    };
  }

  averageVisibility(points) {
    return points.reduce((t, p) => t + (p.visibility || 0), 0) / points.length;
  }

  // ─── Exercise Analysers ───────────────────────────────────────────────────

  analyzeCurrentExercise(metrics) {
    switch (this.exerciseSelect ? this.exerciseSelect.value : 'squat') {
      case 'pushup':         this.analyzePushup(metrics);         break;
      case 'bicep-curl':     this.analyzeBicepCurl(metrics);     break;
      case 'shoulder-press': this.analyzeShoulderPress(metrics); break;
      case 'lunge':          this.analyzeLunge(metrics);          break;
      case 'deadlift':       this.analyzeDeadlift(metrics);       break;
      case 'glute-bridge':   this.analyzeGluteBridge(metrics);   break;
      case 'high-knees':     this.analyzeHighKnees(metrics);     break;
      case 'crunch':         this.analyzeCrunch(metrics);        break;
      case 'burpee':         this.analyzeBurpee(metrics);        break;
      case 'plank':          this.analyzePlank(metrics);          break;
      case 'jumping-jack':   this.analyzeJumpingJack(metrics);    break;
      case 'squat':
      default:               this.analyzeSquat(metrics);          break;
    }
  }

  // ── Squat ────────────────────────────────────────────────────────────────
  // Rep cycle: standing (avgKnee > 155) → squat (avgKnee < 100) → standing
  // Using hysteresis: down threshold 100, up threshold 155 — wide gap prevents noise
  analyzeSquat(metrics) {
    const feedback = [];
    let score = 100;

    const smAvgKnee = this._smoothAngle(metrics.avgKnee);
    // Squat: knees significantly bent
    const isDown = smAvgKnee < 100;
    // Standing: knees close to straight
    const isUp   = smAvgKnee > 155;

    if (metrics.visibility < 0.5) { score -= 25; feedback.push('Keep your full body visible'); }
    if (metrics.torsoAngle > 30)  { score -= 22; feedback.push('Straighten Your Back'); }
    if (!metrics.kneeAligned)     { score -= 18; feedback.push('Keep Your Knees Aligned'); }
    // Prompt to go lower only if mid-range and we're in the down phase
    if (smAvgKnee >= 100 && smAvgKnee <= 145 && this.currentState === 'down') {
      score -= 20;
      feedback.push('Go Lower');
    }

    if (isDown && this.currentState === 'up') {
      this.currentState = 'down';
      this.ui.state.textContent = 'Down';
    }
    if (isUp && this.currentState === 'down') {
      this.currentState = 'up';
      this.ui.state.textContent = 'Up';
      this.registerRep(score);
      feedback.unshift('Rep Counted ✓');
    }

    if (!feedback.length) feedback.push('Perfect Form');
    this.updateScore(score);
    this.setFeedback(feedback[0], feedback);
  }

  // ── Push-up ──────────────────────────────────────────────────────────────
  // Down: elbows bend < 90° (chest near floor)
  // Up: elbows extend > 145° (arms mostly straight — not requiring full lock-out)
  analyzePushup(metrics) {
    const feedback = [];
    let score = 100;

    const smElbow = this._smoothAngle(metrics.avgElbow);
    const isDown = smElbow < 90;
    const isUp   = smElbow > 145;

    if (metrics.visibility < 0.45) { score -= 25; feedback.push('Keep your upper body visible'); }
    if (!metrics.bodyLineStable || metrics.torsoAngle > 24) { score -= 24; feedback.push('Straighten Your Back'); }
    if (Math.abs(metrics.leftElbow - metrics.rightElbow) > 30) { score -= 16; feedback.push('Keep Your Arms Even'); }
    if (smElbow >= 90 && smElbow <= 135 && this.currentState === 'down') { score -= 20; feedback.push('Go Lower'); }

    if (isDown && this.currentState === 'up') {
      this.currentState = 'down';
      this.ui.state.textContent = 'Down';
    }
    if (isUp && this.currentState === 'down') {
      this.currentState = 'up';
      this.ui.state.textContent = 'Up';
      this.registerRep(score);
      feedback.unshift('Rep Counted ✓');
    }

    if (!feedback.length) feedback.push('Perfect Form');
    this.updateScore(score);
    this.setFeedback(feedback[0], feedback);
  }

  // ── Lunge ────────────────────────────────────────────────────────────────
  // Down: front knee < 110° (deep lunge)
  // Up: both knees > 150° (standing)
  analyzeLunge(metrics) {
    const feedback = [];
    let score = 100;

    const smLowest  = this._smoothAngle(metrics.lowestKnee);
    const smHighest = metrics.highestKnee; // back leg reference
    const isDown = smLowest < 110;
    const isUp   = smLowest > 155;

    if (metrics.visibility < 0.5)  { score -= 25; feedback.push('Keep your full body visible'); }
    if (metrics.torsoAngle > 30)   { score -= 22; feedback.push('Straighten Your Back'); }
    if (metrics.leftAnkle < 50 || metrics.leftAnkle > 130 || metrics.rightAnkle < 50 || metrics.rightAnkle > 130) {
      score -= 14;
      feedback.push('Keep Your Ankles Stable');
    }
    if (smLowest >= 110 && smLowest <= 145 && this.currentState === 'down') { score -= 20; feedback.push('Go Lower'); }

    if (isDown && this.currentState === 'up') {
      this.currentState = 'down';
      this.ui.state.textContent = 'Down';
    }
    if (isUp && this.currentState === 'down') {
      this.currentState = 'up';
      this.ui.state.textContent = 'Up';
      this.registerRep(score);
      feedback.unshift('Rep Counted ✓');
    }

    if (!feedback.length) feedback.push('Perfect Form');
    this.updateScore(score);
    this.setFeedback(feedback[0], feedback);
  }

  // ── Plank ─────────────────────────────────────────────────────────────────
  // No reps — just form scoring & hold feedback
  analyzePlank(metrics) {
    const feedback = [];
    let score = 100;
    this.currentState = 'hold';
    this.ui.state.textContent = 'Hold';

    if (metrics.visibility < 0.45)                { score -= 25; feedback.push('Keep your full body visible'); }
    if (!metrics.bodyLineStable || metrics.torsoAngle > 24) { score -= 32; feedback.push('Straighten Your Back'); }
    if (metrics.avgKnee < 145)                    { score -= 18; feedback.push('Keep Your Legs Straight'); }
    if (metrics.leftShoulder < 45 || metrics.leftShoulder > 125 || metrics.rightShoulder < 45 || metrics.rightShoulder > 125) {
      score -= 16;
      feedback.push('Keep Shoulders Stacked');
    }
    if (!feedback.length) feedback.push('Perfect Form — Hold Strong!');
    this.updateScore(score);
    this.setFeedback(feedback[0], feedback);
  }

  // ── Jumping Jack ──────────────────────────────────────────────────────────
  // Rep cycle: closed (feet together, arms down) → open (feet wide, arms up) → closed
  // isOpen:   feetOpen AND armsOverhead
  // isClosed: neither feetOpen NOR armsOverhead
  analyzeJumpingJack(metrics) {
    const feedback = [];
    let score = 100;

    const isOpen   = metrics.feetOpen && metrics.armsOverhead;
    const isClosed = !metrics.feetOpen && !metrics.armsOverhead;

    if (metrics.visibility < 0.5)  { score -= 25; feedback.push('Keep your full body visible'); }
    if (metrics.feetOpen && !metrics.armsOverhead)  { score -= 24; feedback.push('Raise Your Arms Higher'); }
    if (metrics.armsOverhead && !metrics.feetOpen)  { score -= 20; feedback.push('Step Wider'); }
    if (metrics.torsoAngle > 22)   { score -= 16; feedback.push('Stay Upright'); }

    // State machine: start closed → open → closed = 1 rep
    if (isClosed && this.currentState === 'up') {
      // Stay in 'up' (closed) position — do nothing yet
    }
    if (isOpen && this.currentState === 'up') {
      this.currentState = 'down';   // 'down' = open position
      this.ui.state.textContent = 'Open';
    }
    if (isClosed && this.currentState === 'down') {
      this.currentState = 'up';     // back to closed
      this.ui.state.textContent = 'Closed';
      this.registerRep(score);
      feedback.unshift('Rep Counted ✓');
    }

    if (!feedback.length) feedback.push('Perfect Form');
    this.updateScore(score);
    this.setFeedback(feedback[0], feedback);
  }

  // ── Bicep Curl ───────────────────────────────────────────────────────────
  // Down: arms extended (avgElbow > 145°)
  // Up: arms curled (avgElbow < 65°)
  analyzeBicepCurl(metrics) {
    const feedback = [];
    let score = 100;

    const smElbow = this._smoothAngle(metrics.avgElbow);
    const isDown = smElbow > 145;
    const isUp   = smElbow < 65;

    if (metrics.visibility < 0.45) { score -= 25; feedback.push('Keep your arms visible'); }
    if (metrics.torsoAngle > 25)   { score -= 20; feedback.push('Avoid swinging your back'); }
    if (Math.abs(metrics.leftElbow - metrics.rightElbow) > 28) { score -= 15; feedback.push('Curl both arms evenly'); }

    if (isDown && this.currentState === 'up') {
      this.currentState = 'down';
      this.ui.state.textContent = 'Extended';
    }
    if (isUp && (this.currentState === 'down' || this.currentState === 'up')) {
      if (this.currentState === 'down') {
        this.currentState = 'up';
        this.ui.state.textContent = 'Curled';
        this.registerRep(score);
        feedback.unshift('Rep Counted ✓');
      }
    }

    if (!feedback.length) feedback.push('Great Bicep Activation!');
    this.updateScore(score);
    this.setFeedback(feedback[0], feedback);
  }

  // ── Shoulder Press ───────────────────────────────────────────────────────
  // Down: elbows bent (avgElbow < 95°)
  // Up: arms pressed overhead (avgElbow > 155° and armsOverhead)
  analyzeShoulderPress(metrics) {
    const feedback = [];
    let score = 100;

    const smElbow = this._smoothAngle(metrics.avgElbow);
    const isDown = smElbow < 95;
    const isUp   = smElbow > 150 && metrics.armsOverhead;

    if (metrics.visibility < 0.45) { score -= 25; feedback.push('Keep your upper body visible'); }
    if (metrics.torsoAngle > 24)   { score -= 22; feedback.push('Keep core tight — don’t arch back'); }
    if (!metrics.shouldersLevel)   { score -= 15; feedback.push('Press evenly with both shoulders'); }

    if (isDown && this.currentState === 'up') {
      this.currentState = 'down';
      this.ui.state.textContent = 'Bottom';
    }
    if (isUp && this.currentState === 'down') {
      this.currentState = 'up';
      this.ui.state.textContent = 'Lockout';
      this.registerRep(score);
      feedback.unshift('Rep Counted ✓');
    }

    if (!feedback.length) feedback.push('Strong Overhead Press!');
    this.updateScore(score);
    this.setFeedback(feedback[0], feedback);
  }

  // ── Deadlift ─────────────────────────────────────────────────────────────
  // Down: hip hinge (torsoAngle > 35°)
  // Up: standing tall (torsoAngle < 15°)
  analyzeDeadlift(metrics) {
    const feedback = [];
    let score = 100;

    const isDown = metrics.torsoAngle > 35;
    const isUp   = metrics.torsoAngle < 15;

    if (metrics.visibility < 0.5)  { score -= 25; feedback.push('Keep your full body visible'); }
    if (metrics.torsoAngle > 55)   { score -= 30; feedback.push('Don’t round your lower back'); }
    if (metrics.avgKnee < 85)      { score -= 18; feedback.push('Hinge at hips, don’t squat'); }

    if (isDown && this.currentState === 'up') {
      this.currentState = 'down';
      this.ui.state.textContent = 'Hinged';
    }
    if (isUp && this.currentState === 'down') {
      this.currentState = 'up';
      this.ui.state.textContent = 'Lockout';
      this.registerRep(score);
      feedback.unshift('Rep Counted ✓');
    }

    if (!feedback.length) feedback.push('Solid Posterior Chain Hinge!');
    this.updateScore(score);
    this.setFeedback(feedback[0], feedback);
  }

  // ── Glute Bridge ─────────────────────────────────────────────────────────
  // Down: hips low
  // Up: hips fully extended (torsoAngle < 15°)
  analyzeGluteBridge(metrics) {
    const feedback = [];
    let score = 100;

    const isDown = metrics.torsoAngle > 30;
    const isUp   = metrics.torsoAngle < 15;

    if (metrics.visibility < 0.45) { score -= 25; feedback.push('Keep your hips visible'); }
    if (isDown && this.currentState === 'up') {
      this.currentState = 'down';
      this.ui.state.textContent = 'Bottom';
    }
    if (isUp && this.currentState === 'down') {
      this.currentState = 'up';
      this.ui.state.textContent = 'Bridge Peak';
      this.registerRep(score);
      feedback.unshift('Rep Counted ✓');
    }

    if (!feedback.length) feedback.push('Squeeze Glutes at Top!');
    this.updateScore(score);
    this.setFeedback(feedback[0], feedback);
  }

  // ── High Knees ───────────────────────────────────────────────────────────
  // Alternating knee drive
  analyzeHighKnees(metrics) {
    const feedback = [];
    let score = 100;

    const isKneeHigh = metrics.lowestKnee < 90;

    if (metrics.visibility < 0.5) { score -= 25; feedback.push('Keep legs visible'); }
    if (metrics.torsoAngle > 25)  { score -= 18; feedback.push('Stay upright'); }

    if (isKneeHigh && this.currentState === 'up') {
      this.currentState = 'down';
      this.ui.state.textContent = 'High Knee';
    }
    if (!isKneeHigh && this.currentState === 'down') {
      this.currentState = 'up';
      this.ui.state.textContent = 'Landing';
      this.registerRep(score);
      feedback.unshift('Rep Counted ✓');
    }

    if (!feedback.length) feedback.push('Keep Up the Tempo!');
    this.updateScore(score);
    this.setFeedback(feedback[0], feedback);
  }

  // ── Crunch ───────────────────────────────────────────────────────────────
  // Down: lying flat (torsoAngle < 15°)
  // Up: crunched up (torsoAngle > 28°)
  analyzeCrunch(metrics) {
    const feedback = [];
    let score = 100;

    const isUp   = metrics.torsoAngle > 28;
    const isDown = metrics.torsoAngle < 15;

    if (metrics.visibility < 0.45) { score -= 25; feedback.push('Keep torso visible'); }

    if (isDown && this.currentState === 'up') {
      this.currentState = 'down';
      this.ui.state.textContent = 'Flat';
    }
    if (isUp && this.currentState === 'down') {
      this.currentState = 'up';
      this.ui.state.textContent = 'Crunch';
      this.registerRep(score);
      feedback.unshift('Rep Counted ✓');
    }

    if (!feedback.length) feedback.push('Engage Core Muscles!');
    this.updateScore(score);
    this.setFeedback(feedback[0], feedback);
  }

  // ── Burpee ───────────────────────────────────────────────────────────────
  // Down: pushup/plank position
  // Up: standing jump position
  analyzeBurpee(metrics) {
    const feedback = [];
    let score = 100;

    const isDown = metrics.bodyLineStable || metrics.avgElbow < 100;
    const isUp   = !metrics.bodyLineStable && metrics.armsOverhead;

    if (metrics.visibility < 0.45) { score -= 25; feedback.push('Keep full body in view'); }

    if (isDown && this.currentState === 'up') {
      this.currentState = 'down';
      this.ui.state.textContent = 'Plank/Drop';
    }
    if (isUp && this.currentState === 'down') {
      this.currentState = 'up';
      this.ui.state.textContent = 'Jump Peak';
      this.registerRep(score);
      feedback.unshift('Rep Counted ✓');
    }

    if (!feedback.length) feedback.push('Explosive Movement!');
    this.updateScore(score);
    this.setFeedback(feedback[0], feedback);
  }

  // ─── Rep Registration ─────────────────────────────────────────────────────

  registerRep() {
    const now = Date.now();
    if (now - this.lastRepAt < this._minRepGap()) return;
    this.repCount += 1;
    this.lastRepAt = now;
    if (this.ui.reps) this.ui.reps.textContent = String(this.repCount);
    this.playSuccessRepSound();

    // Spoken Audio Voice Feedback
    const repMsg = `Rep ${this.repCount}`;
    this.speakVoiceFeedback(repMsg);
  }

  // ─── Score & Feedback ─────────────────────────────────────────────────────

  updateScore(score) {
    const s = Math.max(0, Math.min(100, Math.round(score)));
    if (s === this._lastScore) return;
    this._lastScore = s;
    if (this.ui.score) this.ui.score.textContent = String(s);
    if (this.ui.scoreMeter) this.ui.scoreMeter.style.width = `${s}%`;

    // Trigger low form warning sound if score drops below 60, rate-limited to every 4.5s
    if (s < 60 && s > 0 && this.isCameraRunning) {
      const now = Date.now();
      if (now - this.lastWarningAt > 4500) {
        this.lastWarningAt = now;
        this.playWarningSound();
      }
    }
  }

  setFeedback(primary, messages = []) {
    const msgKey = primary + '|' + (messages ? messages.join(';') : '');
    if (msgKey === this._lastMsgKey) return;
    this._lastMsgKey = msgKey;

    if (this.ui.primaryFeedback) this.ui.primaryFeedback.textContent = primary;
    if (this.ui.feedbackList) {
      this.ui.feedbackList.innerHTML = '';
      messages.slice(0, 4).forEach((msg) => {
        const li = document.createElement('li');
        li.textContent = msg;
        this.ui.feedbackList.appendChild(li);
      });
    }

    // Voice AI speaks the EXACT word-for-word text displayed in Live Feedback!
    if (primary && primary !== 'Start camera to begin analysis') {
      const spokenText = primary.replace('✓', '').trim();
      this.speakVoiceFeedback(spokenText);
    }
  }
}

// ─── Landmark Index ──────────────────────────────────────────────────────────

const PoseLandmarkIndex = {
  NOSE: 0,
  LEFT_SHOULDER: 11, RIGHT_SHOULDER: 12,
  LEFT_ELBOW: 13,    RIGHT_ELBOW: 14,
  LEFT_WRIST: 15,    RIGHT_WRIST: 16,
  LEFT_HIP: 23,      RIGHT_HIP: 24,
  LEFT_KNEE: 25,     RIGHT_KNEE: 26,
  LEFT_ANKLE: 27,    RIGHT_ANKLE: 28,
  LEFT_HEEL: 29,     RIGHT_HEEL: 30,
  LEFT_FOOT_INDEX: 31, RIGHT_FOOT_INDEX: 32
};

function bootFormCorrectionApp() {
  if (document.getElementById('inputVideo') && document.getElementById('outputCanvas')) {
    window.auraFormApp = new FormCorrectionApp();
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', bootFormCorrectionApp);
} else {
  bootFormCorrectionApp();
}
