(function () {
  const app = document.getElementById('dashApp');
  const progressDate = app?.dataset.date || new Date().toISOString().slice(0, 10);

  const tabs = document.querySelectorAll('.dash-nav-btn');
  const panels = document.querySelectorAll('.dash-panel');
  const toast = document.getElementById('auraToast');

  tabs.forEach((btn) => {
    btn.addEventListener('click', () => switchTab(btn.dataset.tab));
  });

  document.querySelectorAll('[data-goto]').forEach((el) => {
    el.addEventListener('click', () => switchTab(el.dataset.goto));
  });

  function switchTab(id) {
    tabs.forEach((t) => t.classList.toggle('active', t.dataset.tab === id));
    panels.forEach((p) => p.classList.toggle('active', p.id === 'panel-' + id));
    if (id === 'progress') {
      updateProgressRing();
      initChartBars();
    }
  }

  function showToast(message) {
    if (!toast) return;
    toast.innerHTML = message;
    toast.classList.add('show');
    clearTimeout(showToast._t);
    showToast._t = setTimeout(() => toast.classList.remove('show'), 4000);
  }

  function buildShareText() {
    const name = app?.dataset.member || 'AuraFit Member';
    const goal = app?.dataset.goal || '';
    const insight = app?.dataset.insight || '';
    const points = app?.dataset.points || '0';
    const streak = app?.dataset.streak || '0';
    let text = `🏋️ ${name}'s AuraFit Plan\n`;
    text += `Goal: ${goal}\n`;
    text += `AuraPoints: ${points} | Streak: ${streak} days\n`;
    if (insight) text += `\nAI Insight: ${insight}\n`;
    text += `\nJoin me at AuraFit — Unleash Your Potential!`;
    return text;
  }

  document.getElementById('sharePlanBtn')?.addEventListener('click', async () => {
    const text = buildShareText();
    const shareData = {
      title: 'My AuraFit Plan',
      text,
      url: window.location.origin + window.location.pathname.replace('dashboard.php', 'index.php'),
    };
    try {
      if (navigator.share) {
        await navigator.share(shareData);
        showToast('Plan shared successfully!');
      } else {
        await navigator.clipboard.writeText(text);
        showToast('Plan copied to clipboard — paste anywhere to share!');
      }
    } catch (e) {
      if (e.name !== 'AbortError') {
        try {
          await navigator.clipboard.writeText(text);
          showToast('Plan copied to clipboard!');
        } catch {
          alert('Copy this to share:\n\n' + text);
        }
      }
    }
  });

  document.getElementById('copyInsightBtn')?.addEventListener('click', async () => {
    const insight = app?.dataset.insight || document.getElementById('aiInsightText')?.textContent || '';
    if (!insight) {
      showToast('No AI insight available yet.');
      return;
    }
    try {
      await navigator.clipboard.writeText(insight);
      showToast('AI recommendation copied!');
    } catch {
      alert(insight);
    }
  });

  document.getElementById('printPlanBtn')?.addEventListener('click', () => {
    window.open('export-plan.php', '_blank');
  });

  async function saveProgress(type, id, completed) {
    const res = await fetch('api/progress.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ type, id, completed, date: progressDate }),
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.error || 'Could not save progress');
    return data;
  }

  function updateAuraUI(aura, completion) {
    if (!aura) return;

    const pts = aura.total_points ?? 0;
    const streak = aura.streak_days ?? 0;

    ['auraPointsTotal', 'overviewAuraPoints'].forEach((id) => {
      const el = document.getElementById(id);
      if (el) el.textContent = pts;
    });
    const streakEl = document.getElementById('auraStreakDays');
    if (streakEl) streakEl.textContent = streak;

    if (app) {
      app.dataset.points = String(pts);
      app.dataset.streak = String(streak);
    }

    if (aura.points_earned > 0) {
      let msg = `<strong>+${aura.points_earned} AuraPoints!</strong>`;
      if (aura.streak_bonus > 0) msg += ` Includes +${aura.streak_bonus} streak bonus!`;
      showToast(msg);
    }

    if (completion?.overall_pct !== undefined) {
      const dayBar = document.getElementById('overviewDayPct');
      if (dayBar) dayBar.style.width = completion.overall_pct + '%';
      const sidebar = document.getElementById('sidebarPct');
      if (sidebar) sidebar.textContent = completion.overall_pct + '%';
    }
  }

  function updateUI(data) {
    const completion = data.completion || {};
    const pct = completion.overall_pct ?? Math.round(
      ((completion.exercises_pct || 0) + (completion.meals_pct || 0)) / 2
    );

    updateAuraUI(data.aura, completion);

    const ringPct = document.getElementById('ringPct');
    const ringFill = document.getElementById('ringFill');
    if (ringPct && ringFill) {
      ringPct.textContent = pct + '%';
      const circumference = 2 * Math.PI * 52;
      ringFill.style.strokeDasharray = circumference;
      ringFill.style.strokeDashoffset = circumference - (pct / 100) * circumference;
    }

    if (data.stats) {
      const w = document.getElementById('statWorkoutDays');
      const m = document.getElementById('statMealDays');
      if (w) w.textContent = data.stats.workout_streak;
      if (m) m.textContent = data.stats.meal_streak;
    }

    document.querySelectorAll('.panel-head__badge').forEach((badge, i) => {
      if (i === 0 && completion.exercises_pct !== undefined) badge.textContent = completion.exercises_pct + '% done';
      if (i === 1 && completion.meals_pct !== undefined) badge.textContent = completion.meals_pct + '% logged';
    });

    const exLabel = document.getElementById('ringExLabel');
    const meLabel = document.getElementById('ringMealLabel');
    if (exLabel && data.data) {
      const totalEx = document.querySelectorAll('.exercise-done').length;
      exLabel.textContent = data.data.completed_exercises.length + '/' + totalEx;
    }
    if (meLabel && data.data) {
      const totalMe = document.querySelectorAll('.meal-row').length;
      meLabel.textContent = data.data.completed_meals.length + '/' + totalMe;
    }

    document.querySelectorAll('.bento-progress__bar span').forEach((bar, idx) => {
      if (completion.exercises_pct === undefined) return;
      if (idx === 0) bar.style.width = completion.exercises_pct + '%';
      if (idx === 1) bar.style.width = completion.meals_pct + '%';
    });

    document.querySelectorAll('.chart-bar').forEach((bar, idx) => {
      if (idx === 1 && completion.exercises_pct !== undefined) {
        bar.dataset.val = completion.exercises_pct;
        const fill = bar.querySelector('.chart-bar__fill');
        if (fill) fill.style.width = completion.exercises_pct + '%';
      }
      if (idx === 2 && completion.meals_pct !== undefined) {
        bar.dataset.val = completion.meals_pct;
        const fill = bar.querySelector('.chart-bar__fill');
        if (fill) fill.style.width = completion.meals_pct + '%';
      }
    });
  }

  document.querySelectorAll('.exercise-done').forEach((cb) => {
    cb.addEventListener('change', async () => {
      const id = cb.dataset.id;
      const row = cb.closest('.exercise-row');
      try {
        row?.classList.toggle('is-done', cb.checked);
        const data = await saveProgress('exercise', id, cb.checked);
        updateUI(data);
      } catch (e) {
        cb.checked = !cb.checked;
        row?.classList.toggle('is-done', cb.checked);
        alert(e.message);
      }
    });
  });

  document.querySelectorAll('.meal-btn').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const mealId = btn.dataset.meal;
      const done = btn.dataset.done === '1';
      const row = btn.closest('.meal-row');
      const yesBtn = row?.querySelector('.meal-btn--yes');
      const noBtn = row?.querySelector('.meal-btn--no');

      try {
        const data = await saveProgress('meal', mealId, done);
        row?.classList.toggle('is-done', done);
        yesBtn?.classList.toggle('active', done);
        noBtn?.classList.toggle('active', !done);
        updateUI(data);
      } catch (e) {
        alert(e.message);
      }
    });
  });

  function updateProgressRing() {
    const checkboxes = document.querySelectorAll('.exercise-done');
    const mealsDone = document.querySelectorAll('.meal-row.is-done').length;
    const totalMeals = document.querySelectorAll('.meal-row').length;
    const doneEx = document.querySelectorAll('.exercise-done:checked').length;
    const totalEx = checkboxes.length;
    const total = totalEx + totalMeals;
    const done = doneEx + mealsDone;
    const pct = total ? Math.round((done / total) * 100) : 0;

    const ring = document.getElementById('ringFill');
    const label = document.getElementById('ringPct');
    if (!ring || !label) return;
    const circumference = 2 * Math.PI * 52;
    ring.style.strokeDasharray = circumference;
    ring.style.strokeDashoffset = circumference - (pct / 100) * circumference;
    label.textContent = pct + '%';
  }

  function initChartBars() {
    document.querySelectorAll('.chart-bar').forEach((bar) => {
      const val = parseFloat(bar.dataset.val) || 0;
      const fill = bar.querySelector('.chart-bar__fill');
      if (fill) fill.style.width = Math.min(100, val) + '%';
    });
  }

  // Mobile Sidebar Toggle
  const sidebar = document.querySelector('.dash-sidebar');
  const sidebarToggle = document.getElementById('dashSidebarToggle');
  if (sidebar && sidebarToggle) {
    // Toggle on click
    sidebarToggle.addEventListener('click', (e) => {
      e.stopPropagation();
      sidebar.classList.toggle('open');
      sidebarToggle.classList.toggle('active');
    });

    // Close when clicking outside of the sidebar
    document.addEventListener('click', (e) => {
      if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && e.target !== sidebarToggle) {
        sidebar.classList.remove('open');
        sidebarToggle.classList.remove('active');
      }
    });

    // Close when navigating tabs on mobile
    tabs.forEach((btn) => {
      btn.addEventListener('click', () => {
        sidebar.classList.remove('open');
        sidebarToggle.classList.remove('active');
      });
    });
  }

  // ── WebBluetooth Heart Rate Sensor Integration ──
  let bleDevice = null;
  let bleCharacteristic = null;
  const bleConnectBtn = document.getElementById('bleConnectBtn');
  const bleBpmText = document.getElementById('bleBpmText');
  const bleHeartIcon = document.getElementById('bleHeartIcon');

  if (bleConnectBtn) {
    bleConnectBtn.addEventListener('click', async () => {
      if (bleDevice && bleDevice.gatt.connected) {
        disconnectBLE();
        return;
      }

      try {
        bleConnectBtn.disabled = true;
        bleConnectBtn.textContent = 'Scanning...';
        bleBpmText.textContent = 'Connecting...';

        bleDevice = await navigator.bluetooth.requestDevice({
          filters: [{ services: ['heart_rate'] }]
        });

        bleDevice.addEventListener('gattserverdisconnected', onBLEDisconnected);

        const server = await bleDevice.gatt.connect();
        const service = await server.getPrimaryService('heart_rate');
        bleCharacteristic = await service.getCharacteristic('heart_rate_measurement');

        await bleCharacteristic.startNotifications();
        bleCharacteristic.addEventListener('characteristicvaluechanged', handleHeartRateChanged);

        bleConnectBtn.disabled = false;
        bleConnectBtn.textContent = 'Disconnect';
        bleConnectBtn.className = 'btn btn--primary btn--sm';
        bleHeartIcon.style.display = 'inline-block';
        bleHeartIcon.style.animation = 'pulse 0.8s infinite alternate';
        showToast('❤️ BLE Heart Rate Strap connected successfully!');
      } catch (err) {
        console.error(err);
        bleConnectBtn.disabled = false;
        bleConnectBtn.textContent = 'Connect Strap';
        bleConnectBtn.className = 'btn btn--outline btn--sm';
        bleBpmText.textContent = 'Disconnected';
        bleHeartIcon.style.display = 'none';
        if (err.name !== 'NotFoundError') {
          showToast('⚠️ BLE connection failed: ' + err.message);
        }
      }
    });
  }

  function handleHeartRateChanged(event) {
    const value = event.target.value;
    const flags = value.getUint8(0);
    const rate16 = flags & 0x1;
    let bpm = 0;
    if (rate16) {
      bpm = value.getUint16(1, true);
    } else {
      bpm = value.getUint8(1);
    }
    
    if (bleBpmText) {
      bleBpmText.innerHTML = `${bpm} <span style="font-size: 0.75rem; font-weight: normal; color: var(--gray);">BPM</span>`;
    }

    // Dynamic animation speed based on heart rate
    if (bleHeartIcon) {
      const duration = Math.max(0.3, 60 / bpm); // beats per second
      bleHeartIcon.style.animationDuration = `${duration}s`;
    }
  }

  function disconnectBLE() {
    if (bleDevice && bleDevice.gatt.connected) {
      bleDevice.gatt.disconnect();
    }
  }

  function onBLEDisconnected() {
    bleConnectBtn.textContent = 'Connect Strap';
    bleConnectBtn.className = 'btn btn--outline btn--sm';
    bleBpmText.textContent = 'Disconnected';
    if (bleHeartIcon) {
      bleHeartIcon.style.display = 'none';
      bleHeartIcon.style.animation = '';
    }
    showToast('❤️ Heart Rate Strap Disconnected');
    bleDevice = null;
    bleCharacteristic = null;
  }

  updateProgressRing();
  initChartBars();
})();
