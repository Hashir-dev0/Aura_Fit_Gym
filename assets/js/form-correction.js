class FormCorrectionApp {
  constructor() {
    this.video = document.getElementById('inputVideo');
    this.canvas = document.getElementById('outputCanvas');
    this.ctx = this.canvas.getContext('2d');
    this.exerciseSelect = document.getElementById('exerciseSelect');
    this.startButton = document.getElementById('startCameraBtn');
    this.cameraToggleButton = document.getElementById('cameraToggleBtn');
    this.resetButton = document.getElementById('resetSessionBtn');

    this.ui = {
      reps: document.getElementById('repCount'),
      state: document.getElementById('exerciseState'),
      score: document.getElementById('formScore'),
      scoreMeter: document.getElementById('scoreMeter'),
      primaryFeedback: document.getElementById('primaryFeedback'),
      feedbackList: document.getElementById('feedbackList'),
      voiceStatus: document.getElementById('voiceCoachStatus'),
      voiceResponse: document.getElementById('voiceCoachResponse'),
      voiceTranscript: document.getElementById('voiceCoachTranscript'),
      voiceButton: document.getElementById('voiceCoachBtn'),
      voiceMuteButton: document.getElementById('voiceMuteBtn')
    };

    this.colors = {
      correct: '#22c55e',
      wrong: '#ef4444',
      neutral: '#ffffff'
    };

    this.pose = null;
    this.camera = null;
    this.repCount = 0;
    // State: 'up' / 'down' / 'hold'
    this.currentState = 'up';
    this.lastRepAt = 0;
    this.lastExercise = this.exerciseSelect.value;
    this.isCameraRunning = false;
    this.isCameraChanging = false;
    this.recognition = null;
    this.isListening = false;
    this.isVoiceMuted = false;

    // Per-exercise hysteresis buffers
    // We store a small rolling window of angle readings to avoid single-frame noise
    this._angleBuffer = [];
    this._bufferSize = 5;

    this.bindEvents();
    this.setupVoiceCoach();
    this.updateCameraButtons(false);
    this.setFeedback('Start camera to begin analysis', [
      'Stand where your full body is visible.',
      'Use side or three-quarter view for best angle detection.'
    ]);
  }

  // ─── Utility ─────────────────────────────────────────────────────────────

  _smoothAngle(newVal) {
    this._angleBuffer.push(newVal);
    if (this._angleBuffer.length > this._bufferSize) this._angleBuffer.shift();
    return Math.round(this._angleBuffer.reduce((s, v) => s + v, 0) / this._angleBuffer.length);
  }

  _resetBuffer() {
    this._angleBuffer = [];
  }

  // Minimum milliseconds between rep registrations (per exercise)
  _minRepGap() {
    const gaps = {
      squat: 800,
      pushup: 700,
      lunge: 900,
      plank: 0,        // no reps
      'jumping-jack': 500
    };
    return gaps[this.exerciseSelect.value] ?? 700;
  }

  // ─── Events ──────────────────────────────────────────────────────────────

  bindEvents() {
    this.startButton.addEventListener('click', () => this.toggleCamera());
    this.cameraToggleButton.addEventListener('click', () => this.toggleCamera());
    this.resetButton.addEventListener('click', () => this.resetSession());
    this.exerciseSelect.addEventListener('change', () => this.resetSession());
    this.ui.voiceButton?.addEventListener('click', () => this.toggleVoiceCoach());
    this.ui.voiceMuteButton?.addEventListener('click', () => this.toggleVoiceMute());
    window.addEventListener('resize', () => this.resizeCanvas());
  }

  // ─── Voice Coach ─────────────────────────────────────────────────────────

  setupVoiceCoach() {
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;

    if (!SpeechRecognition || !window.speechSynthesis) {
      this.setVoiceStatus('Voice coach unsupported');
      if (this.ui.voiceButton) this.ui.voiceButton.disabled = true;
      this.setVoiceResponse('Use Chrome or Edge for voice coaching.');
      return;
    }

    this.recognition = new SpeechRecognition();
    this.recognition.lang = 'en-US';
    this.recognition.continuous = false;
    this.recognition.interimResults = false;

    this.recognition.onstart = () => {
      this.isListening = true;
      this.setVoiceStatus('Listening');
      this.ui.voiceButton.textContent = 'Stop Listening';
    };

    this.recognition.onend = () => {
      this.isListening = false;
      this.setVoiceStatus('Voice coach ready');
      this.ui.voiceButton.textContent = 'Start Voice Coach';
    };

    this.recognition.onerror = () => {
      this.isListening = false;
      this.setVoiceStatus('Mic permission needed');
      this.ui.voiceButton.textContent = 'Start Voice Coach';
    };

    this.recognition.onresult = (event) => {
      const transcript = event.results?.[0]?.[0]?.transcript?.trim() || '';
      if (!transcript) return;
      this.ui.voiceTranscript.textContent = transcript;
      const response = this.getIronBuddyResponse(transcript);
      this.setVoiceResponse(response);
      this.speakIronBuddy(response);
    };
  }

  toggleVoiceCoach() {
    if (!this.recognition) {
      this.setVoiceResponse('Voice coach is not supported in this browser.');
      return;
    }
    if (this.isListening) {
      this.recognition.stop();
      return;
    }
    try {
      this.recognition.start();
    } catch (error) {
      this.setVoiceStatus('Voice coach ready');
    }
  }

  toggleVoiceMute() {
    this.isVoiceMuted = !this.isVoiceMuted;
    this.ui.voiceMuteButton.textContent = this.isVoiceMuted ? 'Unmute Voice' : 'Mute Voice';
    if (this.isVoiceMuted && window.speechSynthesis) window.speechSynthesis.cancel();
  }

  setVoiceStatus(message) {
    if (this.ui.voiceStatus) this.ui.voiceStatus.textContent = message;
  }

  setVoiceResponse(message) {
    if (this.ui.voiceResponse) this.ui.voiceResponse.textContent = message;
  }

  speakIronBuddy(message) {
    if (this.isVoiceMuted || !window.speechSynthesis) return;
    window.speechSynthesis.cancel();
    const utterance = new SpeechSynthesisUtterance(message);
    utterance.rate = 1.04;
    utterance.pitch = 1;
    window.speechSynthesis.speak(utterance);
  }

  getIronBuddyResponse(input) {
    const text = input.toLowerCase();
    if (!this.isFitnessRequest(text)) {
      return "I can't help with that right now, boss. Let's focus on crushing this workout.";
    }
    if (this.hasAny(text, ['finished', 'done', 'completed', 'set over', 'set is over'])) {
      return 'Awesome set! Start your rest, hydrate, and get ready for the next one.';
    }
    if (this.hasAny(text, ['tired', 'quit', 'exhausted', 'cant', "can't", 'give up'])) {
      return 'Do not quit now. Drop the weight slightly, breathe, and give me clean reps.';
    }
    if (text.includes('deadlift')) return 'Feet hip-width, brace hard, and keep the bar close. Drive through your heels.';
    if (text.includes('bench')) return 'Pin your shoulders back and keep your feet planted. Control the bar, then press strong.';
    if (text.includes('squat')) return 'Core tight, chest tall, knees tracking with toes. Give me smooth depth.';
    if (text.includes('push')) return 'Brace your core and keep your body straight. Lower with control, then press strong.';
    if (text.includes('plank')) return 'Squeeze glutes, ribs down, and hold one straight line. Stay locked in.';
    if (text.includes('lunge')) return 'Step strong, torso tall, front knee tracking clean. Control the drop.';
    if (this.hasAny(text, ['start', 'ready', 'next', 'go'])) return "Let's work! Give me controlled reps and keep your form sharp.";
    if (this.hasAny(text, ['rest', 'break'])) return 'Good call. Breathe deep, shake it out, and be ready for the next set.';
    return "I'm with you. Keep moving with clean form and finish this set strong.";
  }

  isFitnessRequest(text) {
    return this.hasAny(text, [
      'workout', 'exercise', 'set', 'rep', 'rest', 'weight', 'gym', 'lift', 'train',
      'squat', 'pushup', 'push-up', 'bench', 'deadlift', 'lunge', 'plank', 'cardio',
      'protein', 'meal', 'calorie', 'tired', 'quit', 'start', 'done', 'finished'
    ]);
  }

  hasAny(text, words) {
    return words.some((w) => text.includes(w));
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
    if (!window.Pose || !window.Camera) {
      this.setFeedback('MediaPipe could not load', ['Check your internet connection and reload this page.']);
      return;
    }

    this.isCameraChanging = true;
    this.setCameraButtonsDisabled(true);
    this.cameraToggleButton.textContent = 'Starting camera...';

    try {
      if (!this.pose) {
        this.pose = new Pose({
          locateFile: (file) => `https://cdn.jsdelivr.net/npm/@mediapipe/pose/${file}`
        });

        this.pose.setOptions({
          modelComplexity: 1,
          smoothLandmarks: true,
          enableSegmentation: false,
          minDetectionConfidence: 0.55,
          minTrackingConfidence: 0.55
        });

        this.pose.onResults((results) => this.onPoseResults(results));
      }

      this.camera = new Camera(this.video, {
        width: 1280,
        height: 720,
        onFrame: async () => {
          if (this.isCameraRunning && this.pose) {
            await this.pose.send({ image: this.video });
          }
        }
      });

      this.isCameraRunning = true;
      await this.camera.start();
      this.resizeCanvas();
      this.updateCameraButtons(true);
      this.setFeedback('Tracking body landmarks', ['Move through a controlled full repetition.']);
    } catch (error) {
      this.isCameraRunning = false;
      this.updateCameraButtons(false);
      this.setFeedback('Unable to start camera', [
        'Allow webcam permission in your browser.',
        'Use HTTPS or localhost so camera access is available.'
      ]);
    } finally {
      this.isCameraChanging = false;
      this.setCameraButtonsDisabled(false);
    }
  }

  stopCamera() {
    if (this.camera && typeof this.camera.stop === 'function') this.camera.stop();
    if (this.video.srcObject) {
      this.video.srcObject.getTracks().forEach((t) => t.stop());
      this.video.srcObject = null;
    }
    this.camera = null;
    this.isCameraRunning = false;
    this.updateCameraButtons(false);
    this.clearCanvas();
    this.setFeedback('Camera turned off', ['Turn Camera On when you are ready to continue.']);
  }

  updateCameraButtons(isRunning) {
    const label = isRunning ? 'Turn Camera Off' : 'Turn Camera On';
    this.cameraToggleButton.textContent = label;
    this.startButton.textContent = label;
  }

  setCameraButtonsDisabled(isDisabled) {
    this.cameraToggleButton.disabled = isDisabled;
    this.startButton.disabled = isDisabled;
  }

  // ─── Session ─────────────────────────────────────────────────────────────

  resetSession() {
    this.repCount = 0;
    this.currentState = 'up';
    this.lastRepAt = 0;
    this.lastExercise = this.exerciseSelect.value;
    this._resetBuffer();
    this.ui.reps.textContent = '0';
    this.ui.state.textContent = 'Up';
    this.updateScore(0);
    this.setFeedback('Session reset', ['Begin with a steady starting position.']);
    this.updatePreviewImage();
  }

  updatePreviewImage() {
    const previewImg = document.getElementById('exercisePreviewImg');
    if (previewImg) {
      previewImg.src = `assets/images/exercises/${this.exerciseSelect.value}.png`;
    }
  }

  resizeCanvas() {
    const rect = this.canvas.getBoundingClientRect();
    this.canvas.width = Math.max(1, Math.round(rect.width));
    this.canvas.height = Math.max(1, Math.round(rect.height));
    this.ctx.setTransform(1, 0, 0, 1, 0, 0);
  }

  clearCanvas() {
    this.resizeCanvas();
    this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
  }

  // ─── Pose Processing ─────────────────────────────────────────────────────

  onPoseResults(results) {
    if (!this.isCameraRunning) return;

    this.resizeCanvas();
    const width = this.canvas.clientWidth;
    const height = this.canvas.clientHeight;

    this.ctx.clearRect(0, 0, width, height);
    this.ctx.save();
    this.ctx.scale(-1, 1);
    this.ctx.translate(-width, 0);
    this.ctx.drawImage(results.image, 0, 0, width, height);
    this.ctx.restore();

    if (!results.poseLandmarks) {
      this.updateScore(0);
      this.setFeedback('Step into frame', ['Make sure hips, shoulders, knees, and ankles are visible.']);
      return;
    }

    const metrics = this.calculateMetrics(results.poseLandmarks);
    this.drawSkeleton(results.poseLandmarks, metrics, width, height);

    if (this.exerciseSelect.value !== this.lastExercise) this.resetSession();

    this.analyzeCurrentExercise(metrics);
  }

  // ─── Skeleton Drawing ─────────────────────────────────────────────────────

  drawSkeleton(landmarks, metrics, width, height) {
    const statusMap = this.getJointStatusMap(metrics);
    this.ctx.save();
    this.ctx.scale(-1, 1);
    this.ctx.translate(-width, 0);
    statusMap.segments.forEach((seg) => this.drawSegment(landmarks[seg.from], landmarks[seg.to], width, height, seg.color));
    Object.entries(statusMap.joints).forEach(([index, color]) => this.drawJoint(landmarks[Number(index)], width, height, color));
    this.ctx.restore();
  }

  drawSegment(from, to, width, height, color) {
    if (!from || !to) return;
    this.ctx.beginPath();
    this.ctx.moveTo(from.x * width, from.y * height);
    this.ctx.lineTo(to.x * width, to.y * height);
    this.ctx.strokeStyle = color;
    this.ctx.lineWidth = 5;
    this.ctx.lineCap = 'round';
    this.ctx.stroke();
  }

  drawJoint(point, width, height, color) {
    if (!point) return;
    this.ctx.beginPath();
    this.ctx.arc(point.x * width, point.y * height, 6, 0, Math.PI * 2);
    this.ctx.fillStyle = color;
    this.ctx.strokeStyle = '#050505';
    this.ctx.lineWidth = 2;
    this.ctx.fill();
    this.ctx.stroke();
  }

  getJointStatusMap(metrics) {
    switch (this.exerciseSelect.value) {
      case 'pushup':       return this.getPushupJointStatusMap(metrics);
      case 'lunge':        return this.getLungeJointStatusMap(metrics);
      case 'plank':        return this.getPlankJointStatusMap(metrics);
      case 'jumping-jack': return this.getJumpingJackJointStatusMap(metrics);
      case 'squat':
      default:             return this.getSquatJointStatusMap(metrics);
    }
  }

  getSquatJointStatusMap(metrics) {
    const lm = PoseLandmarkIndex;
    const joints = {}, segments = [];
    const lk = this.statusColor(metrics.leftKnee <= 110 || metrics.leftKnee >= 150);
    const rk = this.statusColor(metrics.rightKnee <= 110 || metrics.rightKnee >= 150);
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
    const lm = PoseLandmarkIndex;
    const leftKnee      = this.calculateAngle(landmarks[lm.LEFT_HIP],      landmarks[lm.LEFT_KNEE],   landmarks[lm.LEFT_ANKLE]);
    const rightKnee     = this.calculateAngle(landmarks[lm.RIGHT_HIP],     landmarks[lm.RIGHT_KNEE],  landmarks[lm.RIGHT_ANKLE]);
    const leftElbow     = this.calculateAngle(landmarks[lm.LEFT_SHOULDER],  landmarks[lm.LEFT_ELBOW],  landmarks[lm.LEFT_WRIST]);
    const rightElbow    = this.calculateAngle(landmarks[lm.RIGHT_SHOULDER], landmarks[lm.RIGHT_ELBOW], landmarks[lm.RIGHT_WRIST]);
    const leftAnkle     = this.calculateAngle(landmarks[lm.LEFT_KNEE],      landmarks[lm.LEFT_ANKLE],  landmarks[lm.LEFT_FOOT_INDEX]);
    const rightAnkle    = this.calculateAngle(landmarks[lm.RIGHT_KNEE],     landmarks[lm.RIGHT_ANKLE], landmarks[lm.RIGHT_FOOT_INDEX]);
    const leftShoulder  = this.calculateAngle(landmarks[lm.LEFT_ELBOW],     landmarks[lm.LEFT_SHOULDER], landmarks[lm.LEFT_HIP]);
    const rightShoulder = this.calculateAngle(landmarks[lm.RIGHT_ELBOW],    landmarks[lm.RIGHT_SHOULDER], landmarks[lm.RIGHT_HIP]);

    const leftShoulderPt  = landmarks[lm.LEFT_SHOULDER];
    const rightShoulderPt = landmarks[lm.RIGHT_SHOULDER];
    const leftHip         = landmarks[lm.LEFT_HIP];
    const rightHip        = landmarks[lm.RIGHT_HIP];
    const leftKneePt      = landmarks[lm.LEFT_KNEE];
    const rightKneePt     = landmarks[lm.RIGHT_KNEE];
    const leftAnklePt     = landmarks[lm.LEFT_ANKLE];
    const rightAnklePt    = landmarks[lm.RIGHT_ANKLE];
    const leftWrist       = landmarks[lm.LEFT_WRIST];
    const rightWrist      = landmarks[lm.RIGHT_WRIST];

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
    const dx = Math.abs(shoulderMid.x - hipMid.x);
    const dy = Math.abs(shoulderMid.y - hipMid.y);
    if (!dy) return 90;
    return Math.round(Math.atan(dx / dy) * 180 / Math.PI);
  }

  midpoint(a, b) {
    return {
      x: (a.x + b.x) / 2,
      y: (a.y + b.y) / 2,
      z: ((a.z || 0) + (b.z || 0)) / 2,
      visibility: ((a.visibility || 0) + (b.visibility || 0)) / 2
    };
  }

  averageVisibility(points) {
    return points.reduce((t, p) => t + (p.visibility || 0), 0) / points.length;
  }

  // ─── Exercise Analysers ───────────────────────────────────────────────────

  analyzeCurrentExercise(metrics) {
    switch (this.exerciseSelect.value) {
      case 'pushup':       this.analyzePushup(metrics);      break;
      case 'lunge':        this.analyzeLunge(metrics);       break;
      case 'plank':        this.analyzePlank(metrics);       break;
      case 'jumping-jack': this.analyzeJumpingJack(metrics); break;
      case 'squat':
      default:             this.analyzeSquat(metrics);       break;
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
      this.registerRep();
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
      this.registerRep();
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
      this.registerRep();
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
      this.registerRep();
      feedback.unshift('Rep Counted ✓');
    }

    if (!feedback.length) feedback.push('Perfect Form');
    this.updateScore(score);
    this.setFeedback(feedback[0], feedback);
  }

  // ─── Rep Registration ─────────────────────────────────────────────────────

  registerRep() {
    const now = Date.now();
    if (now - this.lastRepAt < this._minRepGap()) return;
    this.repCount += 1;
    this.lastRepAt = now;
    this.ui.reps.textContent = String(this.repCount);

    // Flash the rep counter for visual feedback
    this.ui.reps.classList.remove('rep-flash');
    void this.ui.reps.offsetWidth; // reflow
    this.ui.reps.classList.add('rep-flash');
  }

  // ─── Score & Feedback ─────────────────────────────────────────────────────

  updateScore(score) {
    const s = Math.max(0, Math.min(100, Math.round(score)));
    this.ui.score.textContent = String(s);
    this.ui.scoreMeter.style.width = `${s}%`;
  }

  setFeedback(primary, messages) {
    this.ui.primaryFeedback.textContent = primary;
    this.ui.feedbackList.innerHTML = '';
    messages.slice(0, 4).forEach((msg) => {
      const li = document.createElement('li');
      li.textContent = msg;
      this.ui.feedbackList.appendChild(li);
    });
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

document.addEventListener('DOMContentLoaded', () => {
  new FormCorrectionApp();
});
