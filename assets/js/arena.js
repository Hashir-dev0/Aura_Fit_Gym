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
    return fetch('api/arena.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action, ...body }),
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
})();
