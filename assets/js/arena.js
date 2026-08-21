(function () {
  'use strict';

  const panel = document.getElementById('panel-arena');
  if (!panel) return;

  const session = document.getElementById('arenaSession');
  const sessionTitle = document.getElementById('arenaSessionTitle');
  const sessionMeta = document.getElementById('arenaSessionMeta');
  const timerEl = document.getElementById('arenaTimer');
  const repFill = document.getElementById('arenaRepFill');
  const repCount = document.getElementById('arenaRepCount');
  const attemptIdInput = document.getElementById('arenaAttemptId');
  const targetRepsInput = document.getElementById('arenaTargetReps');
  const durationInput = document.getElementById('arenaDurationSec');
  const startedAtInput = document.getElementById('arenaStartedAt');
  const repBtn = document.getElementById('arenaRepBtn');
  const finishBtn = document.getElementById('arenaFinishBtn');
  const inviteForm = document.getElementById('arenaInviteForm');
  const inviteList = document.getElementById('arenaInviteList');
  const toast = document.getElementById('auraToast');

  let timerInterval = null;
  let currentAttempt = null;

  function showToast(msg) {
    if (!toast) return;
    toast.textContent = msg;
    toast.classList.add('show');
    clearTimeout(showToast._t);
    showToast._t = setTimeout(() => toast.classList.remove('show'), 4000);
  }

  function api(action, body = {}) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    return fetch('api/arena.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action, csrf_token: csrfToken, ...body }),
    }).then((r) => r.json());
  }

  function formatClock(seconds) {
    const m = Math.floor(seconds / 60);
    const s = seconds % 60;
    return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
  }

  function getElapsedSeconds() {
    const started = startedAtInput?.value;
    const limit = parseInt(durationInput?.value || '0', 10);
    if (!started) return 0;
    const elapsed = Math.floor((Date.now() - new Date(started.replace(' ', 'T')).getTime()) / 1000);
    return Math.min(limit, Math.max(0, elapsed));
  }

  function getRemainingSeconds() {
    const limit = parseInt(durationInput?.value || '0', 10);
    return Math.max(0, limit - getElapsedSeconds());
  }

  function updateTimerDisplay() {
    const remaining = getRemainingSeconds();
    if (timerEl) timerEl.textContent = formatClock(remaining);
    if (remaining <= 0 && currentAttempt?.status === 'active') {
      stopTimer();
      syncElapsed(true);
    }
  }

  function startTimer() {
    stopTimer();
    updateTimerDisplay();
    timerInterval = setInterval(updateTimerDisplay, 1000);
  }

  function stopTimer() {
    if (timerInterval) {
      clearInterval(timerInterval);
      timerInterval = null;
    }
  }

  function applyAttempt(attempt) {
    currentAttempt = attempt;
    if (!attempt || attempt.status !== 'active') {
      session?.setAttribute('hidden', '');
      stopTimer();
      return;
    }

    session?.removeAttribute('hidden');
    if (sessionTitle) sessionTitle.textContent = attempt.title || 'Challenge';
    if (sessionMeta) {
      sessionMeta.textContent =
        attempt.exercise_type + ' · ' + attempt.reps_completed + ' / ' + attempt.target_reps + ' reps';
    }
    if (attemptIdInput) attemptIdInput.value = attempt.id;
    if (targetRepsInput) targetRepsInput.value = attempt.target_reps;
    if (durationInput) durationInput.value = attempt.duration_seconds;
    if (startedAtInput) startedAtInput.value = attempt.started_at;
    if (repCount) repCount.textContent = attempt.reps_completed;
    if (repFill) {
      const pct = Math.min(100, Math.round((attempt.reps_completed / attempt.target_reps) * 100));
      repFill.style.width = pct + '%';
    }
    startTimer();
  }

  async function syncElapsed(finishOnExpire) {
    const id = parseInt(attemptIdInput?.value || '0', 10);
    if (!id) return;
    const data = await api('sync', { attempt_id: id, elapsed_seconds: getElapsedSeconds() });
    if (!data.success) return;
    if (data.attempt.status !== 'active') {
      applyAttempt(null);
      showToast(
        data.attempt.status === 'completed'
          ? 'Challenge complete! +' + (data.attempt.points_earned || 0) + ' AuraPoints'
          : 'Time is up — great effort!'
      );
      refreshFeed();
    } else if (finishOnExpire) {
      applyAttempt(data.attempt);
    }
  }

  async function startChallenge(challengeId) {
    const data = await api('start', { challenge_id: challengeId });
    if (!data.success) {
      showToast(data.error || 'Could not start challenge');
      return;
    }
    applyAttempt(data.attempt);
    showToast('Timer started — count every rep!');
    panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  async function addRep() {
    const id = parseInt(attemptIdInput?.value || '0', 10);
    if (!id) return;
    repBtn.disabled = true;
    try {
      const data = await api('rep', { attempt_id: id, delta: 1 });
      if (!data.success) throw new Error(data.error);
      if (data.attempt.status !== 'active') {
        stopTimer();
        applyAttempt(null);
        showToast('Target hit! +' + (data.attempt.points_earned || 25) + ' AuraPoints');
        refreshFeed();
      } else {
        applyAttempt(data.attempt);
      }
    } catch (e) {
      showToast(e.message || 'Could not record rep');
    } finally {
      repBtn.disabled = false;
    }
  }

  async function finishChallenge() {
    const id = parseInt(attemptIdInput?.value || '0', 10);
    if (!id) return;
    stopTimer();
    const data = await api('complete', { attempt_id: id });
    if (data.success) {
      applyAttempt(null);
      showToast('Challenge saved! +' + (data.attempt.points_earned || 0) + ' AuraPoints');
      refreshFeed();
    }
  }

  async function refreshFeed() {
    const data = await api('feed');
    if (!data.success) return;
    if (data.active_attempt) {
      applyAttempt(data.active_attempt);
    }
  }

  panel.querySelectorAll('.arena-start-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = parseInt(btn.dataset.challengeId || '0', 10);
      if (id) startChallenge(id);
    });
  });

  repBtn?.addEventListener('click', addRep);
  finishBtn?.addEventListener('click', finishChallenge);

  inviteForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const email = inviteForm.email.value.trim();
    const data = await api('invite', { email });
    if (!data.success) {
      showToast(data.error || 'Invite failed');
      return;
    }
    showToast('Invite sent! Code: ' + data.invite.invite_code);
    const li = document.createElement('li');
    li.innerHTML = '<span>' + email + '</span><code>' + data.invite.invite_code + '</code>';
    inviteList?.prepend(li);
    inviteForm.reset();
  });

  if (attemptIdInput?.value && parseInt(attemptIdInput.value, 10) > 0) {
    currentAttempt = { status: 'active' };
    startTimer();
  }

  document.querySelector('.dash-nav-btn[data-tab="arena"]')?.addEventListener('click', () => {
    if (currentAttempt?.status === 'active') startTimer();
  });

  // ── WebRTC 1v1 Pose Battle Signaling Controller ──
  const btnHost = document.getElementById('btnHostBattle');
  const btnJoin = document.getElementById('btnJoinBattle');
  const btnLeave = document.getElementById('btnLeaveBattle');
  const txtCode = document.getElementById('txtRoomCode');
  const lblCode = document.getElementById('lblRoomCode');
  const hostArea = document.getElementById('hostCodeArea');
  const stage = document.getElementById('battleStage');
  const localVideo = document.getElementById('localBattleVideo');
  const remoteVideo = document.getElementById('remoteBattleVideo');

  let pc = null;
  let localStream = null;
  let activeRoom = null;
  let myRole = ''; // 'host' or 'guest'
  let pollInterval = null;
  let candInterval = null;
  let pendingCandidates = [];

  const rtcConfig = {
    iceServers: [
      { urls: 'stun:stun.l.google.com:19302' },
      { urls: 'stun:stun1.l.google.com:19302' },
      { urls: 'stun:stun2.l.google.com:19302' }
    ]
  };

  // Helper for WebRTC signaling API calls
  function rtcApi(action, body = {}) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    return fetch('api/webrtc.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action, csrf_token: csrfToken, ...body })
    }).then(r => r.json());
  }

  // Acquire webcam stream
  async function startLocalMedia() {
    try {
      if (!localStream) {
        localStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
      }
      if (localVideo) localVideo.srcObject = localStream;
      return localStream;
    } catch (err) {
      showToast('⚠️ Could not open webcam: ' + err.message);
      throw err;
    }
  }

  // Set up RTCPeerConnection
  function setupPeerConnection() {
    pc = new RTCPeerConnection(rtcConfig);
    pendingCandidates = [];

    // Add local tracks
    if (localStream) {
      localStream.getTracks().forEach(track => pc.addTrack(track, localStream));
    }

    // Handle remote track
    pc.ontrack = (event) => {
      if (remoteVideo) {
        if (event.streams && event.streams[0]) {
          remoteVideo.srcObject = event.streams[0];
        } else {
          let inboundStream = new MediaStream();
          inboundStream.addTrack(event.track);
          remoteVideo.srcObject = inboundStream;
        }
      }
    };

    // Handle ICE candidates with buffering if activeRoom is not yet ready
    pc.onicecandidate = (event) => {
      if (event.candidate) {
        if (activeRoom) {
          rtcApi('add_candidate', {
            room_code: activeRoom,
            candidate: event.candidate,
            role: myRole
          });
        } else {
          pendingCandidates.push(event.candidate);
        }
      }
    };
  }

  function flushPendingCandidates() {
    if (pendingCandidates.length > 0 && activeRoom) {
      pendingCandidates.forEach((cand) => {
        rtcApi('add_candidate', {
          room_code: activeRoom,
          candidate: cand,
          role: myRole
        });
      });
      pendingCandidates = [];
    }
  }

  // Host match flow
  if (btnHost) {
    btnHost.addEventListener('click', async () => {
      try {
        btnHost.disabled = true;
        myRole = 'host';
        
        await startLocalMedia();
        setupPeerConnection();

        const offer = await pc.createOffer();
        await pc.setLocalDescription(offer);

        const data = await rtcApi('host', { offer: JSON.stringify(offer) });
        if (!data.success) throw new Error(data.error || 'Failed to create room');

        activeRoom = data.room_code;
        lblCode.textContent = activeRoom;
        if (hostArea) hostArea.style.display = 'block';
        if (stage) stage.style.display = 'block';
        
        flushPendingCandidates();
        showToast('Room created! Code: ' + activeRoom);

        // Poll for Guest Answer and ICE Candidates
        startPollingForGuest();
      } catch (err) {
        showToast('⚠️ Error hosting match: ' + err.message);
        btnHost.disabled = false;
        cleanupBattle();
      }
    });
  }

  // Join match flow
  if (btnJoin && txtCode) {
    btnJoin.addEventListener('click', async () => {
      const code = txtCode.value.trim().toUpperCase();
      if (!code) {
        showToast('⚠️ Please enter a room code');
        return;
      }

      try {
        btnJoin.disabled = true;
        myRole = 'guest';
        activeRoom = code;

        // Fetch host offer
        const offerData = await fetch(`api/webrtc.php?action=get_offer&room_code=${code}`).then(r => r.json());
        if (!offerData.success) throw new Error(offerData.error || 'Offer not found');

        await startLocalMedia();
        setupPeerConnection();

        const hostOffer = new RTCSessionDescription(JSON.parse(offerData.offer));
        await pc.setRemoteDescription(hostOffer);

        const answer = await pc.createAnswer();
        await pc.setLocalDescription(answer);

        const joinData = await rtcApi('join', { room_code: code, answer: JSON.stringify(answer) });
        if (!joinData.success) throw new Error(joinData.error || 'Join request failed');

        flushPendingCandidates();

        if (stage) stage.style.display = 'block';
        showToast('Joined match lobby!');

        // Poll for Host Candidates
        startPollingHostCandidates();
      } catch (err) {
        showToast('⚠️ Error joining match: ' + err.message);
        btnJoin.disabled = false;
        cleanupBattle();
      }
    });
  }

  // Poll host candidates (Guest side)
  function startPollingHostCandidates() {
    const addedCandidates = new Set();
    candInterval = setInterval(async () => {
      if (!activeRoom) return;
      try {
        const res = await fetch(`api/webrtc.php?action=get_candidates&room_code=${activeRoom}&role=host`).then(r => r.json());
        if (res.success && res.candidates && res.candidates.length > 0) {
          for (let cand of res.candidates) {
            const candStr = JSON.stringify(cand);
            if (!addedCandidates.has(candStr)) {
              addedCandidates.add(candStr);
              if (pc && pc.remoteDescription) {
                await pc.addIceCandidate(new RTCIceCandidate(cand)).catch(() => {});
              }
            }
          }
        }
      } catch (e) {
        console.error('Error fetching candidates:', e);
      }
    }, 1000);
  }

  // Poll guest join/answer (Host side)
  function startPollingForGuest() {
    let answered = false;
    pollInterval = setInterval(async () => {
      if (!activeRoom || answered) return;
      try {
        const res = await fetch(`api/webrtc.php?action=get_answer&room_code=${activeRoom}`).then(r => r.json());
        if (res.success && res.answer) {
          answered = true;
          clearInterval(pollInterval);
          
          const guestAnswer = new RTCSessionDescription(JSON.parse(res.answer));
          await pc.setRemoteDescription(guestAnswer);
          flushPendingCandidates();
          showToast('Opponent connected! Live stream paired.');
          
          // Poll for guest ICE candidates
          startPollingGuestCandidates();
        }
      } catch (e) {
        console.error('Error polling for guest:', e);
      }
    }, 1000);
  }

  // Poll guest candidates (Host side)
  function startPollingGuestCandidates() {
    const addedCandidates = new Set();
    candInterval = setInterval(async () => {
      if (!activeRoom) return;
      try {
        const res = await fetch(`api/webrtc.php?action=get_candidates&room_code=${activeRoom}&role=guest`).then(r => r.json());
        if (res.success && res.candidates && res.candidates.length > 0) {
          for (let cand of res.candidates) {
            const candStr = JSON.stringify(cand);
            if (!addedCandidates.has(candStr)) {
              addedCandidates.add(candStr);
              if (pc && pc.remoteDescription) {
                await pc.addIceCandidate(new RTCIceCandidate(cand)).catch(() => {});
              }
            }
          }
        }
      } catch (e) {
        console.error(e);
      }
    }, 1000);
  }

  // Teardown / Close session
  if (btnLeave) {
    btnLeave.addEventListener('click', () => {
      if (activeRoom) {
        rtcApi('close', { room_code: activeRoom });
      }
      cleanupBattle();
      showToast('Left battle room.');
    });
  }

  function cleanupBattle() {
    clearInterval(pollInterval);
    clearInterval(candInterval);
    pendingCandidates = [];
    
    if (pc) {
      pc.close();
      pc = null;
    }
    
    if (localStream) {
      localStream.getTracks().forEach(track => track.stop());
      localStream = null;
    }
    
    if (localVideo) localVideo.srcObject = null;
    if (remoteVideo) remoteVideo.srcObject = null;
    
    if (btnHost) btnHost.disabled = false;
    if (btnJoin) btnJoin.disabled = false;
    if (hostArea) hostArea.style.display = 'none';
    if (stage) stage.style.display = 'none';
    if (txtCode) txtCode.value = '';
    
    activeRoom = null;
    myRole = '';
  }
})();
