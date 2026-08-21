/**
 * Recovery & Readiness — Premium Redesigned JS
 * Handles: hero scores, daily insight, quick check-in, advanced toggle,
 *          wearable device management (OAuth), live sync, AI insights.
 */
(function () {
  const API      = 'api/recovery.php';
  const WEAR_API = 'api/wearables.php';
  const CIRC     = 2 * Math.PI * 52;

  function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
  }

  const $  = (sel) => document.querySelector(sel);
  const $$ = (sel) => document.querySelectorAll(sel);

  // ── DOM refs ──
  const readinessNum   = $('#recReadinessNum');
  const ringFill       = $('#recRingFill');
  const recoveryRing   = $('#recRecoveryRing');
  const statusText     = $('#recStatusText');
  const statusBadge    = $('#recStatusBadge');
  const dailyInsightTx = $('#recDailyInsightText');
  const form           = $('#recCheckinForm');
  const submitBtn      = $('#recSubmitBtn');
  const sleepSlider    = $('#recSleepHours');
  const sleepVal       = $('#recSleepHoursVal');
  const advToggle      = $('#recAdvancedToggle');
  const advFields      = $('#recAdvancedFields');
  const insightsGrid   = $('#recInsightsList');

  // Wearable refs
  const devicesEmpty   = $('#recDevicesEmpty');
  const addDeviceBtn   = $('#recAddDeviceBtn');
  const deviceList     = $('#recDeviceList');
  const liveSync       = $('#recLiveSync');
  const syncTimeEl     = $('#recSyncTime');
  const syncBtn        = $('#recSyncBtn');
  const syncFreqSel    = $('#recSyncFreq');
  const pickerModal    = $('#recOauthModal');
  const pickerGrid     = $('#recDevicePicker');
  const permModal      = $('#recPermModal');
  const permTitle      = $('#recPermTitle');
  const permProceed    = $('#recOauthProceed');
  const permCancel     = $('#recOauthCancel');
  const permClose      = $('#recPermClose');
  const pickerClose    = $('#recOauthClose');
  const connectBanner  = $('#recConnectSuccess');

  let recoveryLoaded   = false;
  let _pendingProvider = '';

  const PROV_ICONS = { fitbit:'⌚', garmin:'⌚', google_fit:'⌚', apple_health:'⌚', samsung_health:'⌚' };

  // ══════════════════════════ INIT ══════════════════════════

  function initRecoveryPanel() {
    if (recoveryLoaded) return;
    recoveryLoaded = true;
    loadTodayData();
    loadInsights();
    initWearables();
  }

  window.initRecoveryPanel = initRecoveryPanel;

  const observer = new MutationObserver(() => {
    const p = $('#panel-recovery');
    if (p && p.classList.contains('active')) initRecoveryPanel();
  });
  const rp = $('#panel-recovery');
  if (rp) observer.observe(rp, { attributes: true, attributeFilter: ['class'] });

  // ══════════════════════════ FORM CONTROLS ══════════════════════════

  if (sleepSlider && sleepVal) {
    sleepSlider.addEventListener('input', () => { sleepVal.textContent = sleepSlider.value + 'h'; });
  }

  $$('.rec-btn-group').forEach((group) => {
    group.querySelectorAll('button').forEach((btn) => {
      btn.addEventListener('click', () => {
        group.querySelectorAll('button').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        group.dataset.value = btn.dataset.val;
      });
    });
  });

  // Advanced mode toggle
  if (advToggle && advFields) {
    advToggle.addEventListener('click', () => {
      const open = advFields.hidden;
      advFields.hidden = !open;
      advToggle.classList.toggle('is-open', open);
    });
  }

  // ══════════════════════════ FORM SUBMIT ══════════════════════════

  if (form) {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (submitBtn.disabled) return;
      submitBtn.disabled = true;
      submitBtn.textContent = 'Updating...';

      try {
        const payload = {
          action: 'submit',
          csrf_token: getCsrfToken(),
          sleep_hours: parseFloat(sleepSlider?.value || 7),
          sleep_quality: parseInt(getGroupVal('sleep_quality'), 10),
          energy_level: parseInt(getGroupVal('energy_level'), 10),
          soreness_level: parseInt(getGroupVal('soreness_level'), 10),
          stress_level: parseInt(getGroupVal('stress_level'), 10),
          previous_intensity: parseInt(getGroupVal('previous_intensity'), 10),
        };

        const res = await fetch(API, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload),
        });
        const json = await res.json();
        if (!json.success) throw new Error(json.error || 'Submission failed');

        updateScoreDisplay(json.data);
        generateDailyInsight(json.data);
        loadInsights();
        showRecToast(`Readiness: ${json.data.readiness_score}/100 — ${json.data.status_label}`);
      } catch (err) {
        showRecToast('Error: ' + err.message);
      } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg> Update Readiness';
      }
    });
  }

  // ══════════════════════════ TODAY'S DATA ══════════════════════════

  async function loadTodayData() {
    try {
      const res = await fetch(API + '?action=today');
      const json = await res.json();
      if (!json.success || !json.data) return;

      const d = json.data;
      updateScoreDisplay(d);
      generateDailyInsight(d);

      if (d.inputs) {
        if (sleepSlider) {
          sleepSlider.value = d.inputs.sleep_hours;
          if (sleepVal) sleepVal.textContent = d.inputs.sleep_hours + 'h';
        }
        setGroupVal('energy_level', d.inputs.energy_level);
        setGroupVal('soreness_level', d.inputs.soreness_level);
        setGroupVal('sleep_quality', d.inputs.sleep_quality);
        setGroupVal('stress_level', d.inputs.stress_level);
        setGroupVal('previous_intensity', d.inputs.previous_intensity);
      }
    } catch (_) {}
  }

  // ══════════════════════════ SCORE DISPLAY ══════════════════════════

  function updateScoreDisplay(data) {
    const readiness = data.readiness_score ?? 0;
    const recovery  = data.recovery_score ?? 0;
    const status    = data.status || 'yellow';

    // Main readiness ring
    if (readinessNum) readinessNum.textContent = readiness;
    if (ringFill) {
      ringFill.style.strokeDasharray = CIRC;
      ringFill.style.strokeDashoffset = CIRC - (readiness / 100) * CIRC;
      ringFill.className.baseVal = 'rec-ring__fill is-' + status;
    }

    // Recovery ring
    if (recoveryRing) {
      recoveryRing.style.strokeDasharray = CIRC;
      recoveryRing.style.strokeDashoffset = CIRC - (recovery / 100) * CIRC;
      recoveryRing.className.baseVal = 'rec-ring__fill rec-ring__fill--recovery is-' + status;
    }

    // Status text
    const label = data.status_label || '';
    const emoji = data.status_emoji || '';
    if (statusText) {
      statusText.textContent = emoji + ' ' + label;
      statusText.className = 'rec-status-text is-' + status;
    }

    // Hero badge
    if (statusBadge) {
      statusBadge.textContent = emoji + ' ' + label;
      statusBadge.className = 'rec-hero__badge is-' + status;
    }
  }

  // ══════════════════════════ DAILY INSIGHT ══════════════════════════

  function generateDailyInsight(data) {
    if (!dailyInsightTx) return;

    const readiness = data.readiness_score ?? 0;
    const recovery  = data.recovery_score ?? 0;
    const status    = data.status || 'yellow';
    const sleep     = data.inputs?.sleep_hours ?? data.sleep_hours ?? null;
    const energy    = data.inputs?.energy_level ?? null;
    const soreness  = data.inputs?.soreness_level ?? null;

    if (readiness === 0 && recovery === 0) {
      dailyInsightTx.textContent = 'Submit your first check-in to get personalized insights.';
      return;
    }

    const lines = [];

    if (status === 'green') {
      lines.push('Your body is well-recovered today.');
      lines.push('Great day for intense training or PRs.');
    } else if (status === 'yellow') {
      lines.push('Your recovery is moderate today.');
      lines.push('Consider a light or moderate workout.');
    } else {
      lines.push('Your recovery is slightly low today.');
      lines.push('Rest or light movement recommended.');
    }

    if (soreness && soreness >= 4) lines.push('High muscle soreness detected — take it easy.');
    if (energy && energy <= 2) lines.push('Low energy — prioritize rest and nutrition.');
    if (sleep && sleep < 6) lines.push('Short sleep detected — it may affect performance.');

    dailyInsightTx.textContent = lines.slice(0, 2).join(' ');
  }

  // ══════════════════════════ AI INSIGHTS ══════════════════════════

  async function loadInsights() {
    if (!insightsGrid) return;
    try {
      const res = await fetch(API + '?action=insights');
      const json = await res.json();
      if (!json.success || !json.insights) return;

      if (json.insights.length === 0) {
        insightsGrid.innerHTML = '<div class="rec-insight-card rec-insight-card--loading">Log your daily check-in to see insights here.</div>';
        return;
      }

      // Max 3 insights
      const items = json.insights.slice(0, 3);
      insightsGrid.innerHTML = items.map((t) => `<div class="rec-insight-card">${escapeHtml(t)}</div>`).join('');
    } catch (_) {
      insightsGrid.innerHTML = '<div class="rec-insight-card rec-insight-card--loading">Unable to load insights.</div>';
    }
  }

  // ══════════════════════════ WEARABLES ══════════════════════════

  async function initWearables() {
    detectOAuthCallback();
    await Promise.all([loadWearableProviders(), loadWearableStatus()]);
  }

  function detectOAuthCallback() {
    const params = new URLSearchParams(window.location.search);
    const connected = params.get('sw_connected');
    const error = params.get('sw_error');

    if (connected || error) {
      const url = new URL(window.location);
      url.searchParams.delete('sw_connected');
      url.searchParams.delete('sw_error');
      window.history.replaceState({}, '', url);
    }

    if (connected) showConnectSuccess(connected);
    else if (error) showRecToast('Connection failed');
  }

  function showConnectSuccess(name) {
    if (!connectBanner) return;
    const el = $('#recConnectProvName');
    if (el) el.textContent = name.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
    connectBanner.hidden = false;
    setTimeout(() => { connectBanner.hidden = true; }, 6000);
  }

  // ── Provider List ──

  async function loadWearableProviders() {
    try {
      const res = await fetch(WEAR_API + '?action=providers');
      const json = await res.json();
      if (!json.success || !json.providers) return;
      renderDeviceList(json.providers);
    } catch (_) {}
  }

  function renderDeviceList(providers) {
    const connected = providers.filter((p) => p.connected);

    if (connected.length === 0) {
      // Show empty state
      if (devicesEmpty) devicesEmpty.hidden = false;
      if (deviceList) deviceList.hidden = true;
      return;
    }

    if (devicesEmpty) devicesEmpty.hidden = true;
    if (deviceList) {
      deviceList.hidden = false;
      deviceList.innerHTML = connected.map((p) => {
        const lastSync = p.last_sync ? timeAgo(p.last_sync) : 'Pending';
        return `
          <div class="rec-device-row" data-provider="${esc(p.id)}">
            <div class="rec-device-row__icon" style="background:${p.color || 'var(--orange)'}15;color:${p.color || 'var(--orange)'};">
              ${PROV_ICONS[p.id] || '⌚'}
            </div>
            <div class="rec-device-row__info">
              <strong>${esc(p.name)}</strong>
              <div class="rec-device-row__meta">
                <span class="rec-device-row__dot"></span>
                Connected · Synced ${lastSync}
              </div>
            </div>
            <button type="button" class="rec-device-row__action" data-provider="${esc(p.id)}" data-action="disconnect">
              Manage
            </button>
          </div>`;
      }).join('');

      // Bind manage buttons
      deviceList.querySelectorAll('.rec-device-row__action').forEach((btn) => {
        btn.addEventListener('click', () => handleManageDevice(btn));
      });
    }
  }

  async function handleManageDevice(btn) {
    const provider = btn.dataset.provider;
    btn.disabled = true;
    try {
      const res = await fetch(WEAR_API, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'disconnect', provider, csrf_token: getCsrfToken() }),
      });
      const json = await res.json();
      if (!json.success) throw new Error(json.error);
      showRecToast(provider.replace(/_/g, ' ') + ' disconnected');
      await Promise.all([loadWearableProviders(), loadWearableStatus()]);
    } catch (err) {
      showRecToast('Error: ' + err.message);
      btn.disabled = false;
    }
  }

  // ── Wearable Status ──

  async function loadWearableStatus() {
    try {
      const res = await fetch(WEAR_API + '?action=status');
      const json = await res.json();
      if (!json.success) return;
      applyStatus(json.data);
    } catch (_) {}
  }

  function applyStatus(status) {
    const quality = status.data_quality || 'none';
    const hasDevice = !!status.has_device;
    const liveData = status.live_data || null;

    const showLive = hasDevice && quality !== 'none' && liveData;
    if (liveSync) liveSync.hidden = !showLive;

    if (showLive && liveData) {
      populateMetrics(liveData);
      if (syncTimeEl) syncTimeEl.textContent = status.last_sync ? 'Synced ' + timeAgo(status.last_sync) : '';

      // Auto-fill sleep from wearable
      if (liveData.sleep_hours != null && sleepSlider) {
        sleepSlider.value = liveData.sleep_hours;
        sleepSlider.disabled = true;
        if (sleepVal) sleepVal.textContent = liveData.sleep_hours + 'h';
        const field = sleepSlider.closest('.rec-field');
        if (field && !field.querySelector('.rec-device-hint')) {
          const hint = document.createElement('span');
          hint.className = 'rec-device-hint';
          hint.style.cssText = 'font-size:0.65rem;color:#2ecc71;margin-top:2px;';
          hint.textContent = 'Auto from device';
          field.appendChild(hint);
        }
      }
    }

    if (syncFreqSel && status.primary_provider) {
      syncFreqSel.dataset.provider = status.primary_provider;
    }
  }

  function populateMetrics(data) {
    const set = (id, val) => {
      const el = document.getElementById(id);
      if (el) el.textContent = val != null ? fmtNum(val) : '—';
    };
    set('recMetricRHR', data.resting_heart_rate);
    set('recMetricHRV', data.hrv);
    set('recMetricSleep', data.sleep_hours);
    set('recMetricSteps', data.steps);
    set('recMetricCal', data.calories_burned);
  }

  // ══════════════════════════ DEVICE PICKER MODAL ══════════════════════════

  if (addDeviceBtn) {
    addDeviceBtn.addEventListener('click', openPickerModal);
  }

  // ══════════════════════════ SIMULATOR MODE ══════════════════════════

  const simBtn = $('#recSimulatorBtn');
  if (simBtn) {
    simBtn.addEventListener('click', async () => {
      simBtn.disabled = true;
      simBtn.textContent = '⚡ Simulating...';
      try {
        const res = await fetch(API, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'simulate', csrf_token: getCsrfToken() }),
        });
        const json = await res.json();
        if (!json.success) throw new Error(json.error || 'Simulation failed');

        // Update the UI with the simulated data
        updateScoreDisplay(json.data);
        generateDailyInsight(json.data);

        // Show the live sync metrics with simulated data
        if (json.simulated && liveSync) {
          liveSync.hidden = false;
          populateMetrics(json.simulated);
          if (syncTimeEl) syncTimeEl.textContent = 'Simulated just now';
        }

        // Auto-fill the check-in form with simulated sleep
        if (json.simulated?.sleep_hours && sleepSlider) {
          sleepSlider.value = json.simulated.sleep_hours;
          if (sleepVal) sleepVal.textContent = json.simulated.sleep_hours + 'h';
        }

        loadInsights();
        showRecToast('⚡ Simulator: Biometrics populated — RHR ' + (json.simulated?.resting_heart_rate || '—') + ' bpm, HRV ' + (json.simulated?.hrv || '—') + ' ms');
      } catch (err) {
        showRecToast('Simulator error: ' + err.message);
      } finally {
        simBtn.disabled = false;
        simBtn.textContent = '⚡ Simulate Smartwatch Data';
      }
    });
  }

  async function openPickerModal() {
    if (!pickerModal || !pickerGrid) return;
    pickerGrid.innerHTML = '<p style="color:var(--gray);font-size:0.82rem;text-align:center;padding:16px;">Loading devices...</p>';
    pickerModal.hidden = false;

    try {
      const res = await fetch(WEAR_API + '?action=providers');
      const json = await res.json();
      if (!json.success || !json.providers) throw new Error('Could not load');

      pickerGrid.innerHTML = json.providers
        .filter((p) => !p.connected)
        .map((p) => {
          const available = p.configured !== false;
          return `
            <div class="rec-picker-row ${available ? '' : 'is-unavailable'}" data-provider="${esc(p.id)}" data-available="${available}">
              <div class="rec-picker-row__icon" style="background:${p.color || 'var(--orange)'}15;color:${p.color || 'var(--orange)'};">
                ${PROV_ICONS[p.id] || '⌚'}
              </div>
              <span class="rec-picker-row__name">${esc(p.name)}</span>
              <span class="rec-picker-row__arrow">${available ? '→' : ''}</span>
            </div>`;
        }).join('');

      if (!pickerGrid.innerHTML.trim()) {
        pickerGrid.innerHTML = '<p style="color:var(--gray);font-size:0.82rem;text-align:center;padding:16px;">All devices already connected.</p>';
      }

      // Bind clicks
      pickerGrid.querySelectorAll('.rec-picker-row:not(.is-unavailable)').forEach((row) => {
        row.addEventListener('click', () => {
          closePickerModal();
          openPermModal(row.dataset.provider);
        });
      });
    } catch (_) {
      pickerGrid.innerHTML = '<p style="color:var(--gray);font-size:0.82rem;text-align:center;padding:16px;">Unable to load devices.</p>';
    }
  }

  function closePickerModal() {
    if (pickerModal) pickerModal.hidden = true;
  }

  if (pickerClose) pickerClose.addEventListener('click', closePickerModal);
  if (pickerModal) pickerModal.querySelector('.rec-oauth-modal__backdrop')?.addEventListener('click', closePickerModal);

  // ══════════════════════════ PERMISSION MODAL ══════════════════════════

  function openPermModal(provider) {
    _pendingProvider = provider;
    if (permTitle) permTitle.textContent = 'Connect ' + provider.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
    if (permModal) permModal.hidden = false;
  }

  function closePermModal() {
    if (permModal) permModal.hidden = true;
    _pendingProvider = '';
  }

  if (permClose) permClose.addEventListener('click', closePermModal);
  if (permCancel) permCancel.addEventListener('click', closePermModal);
  if (permModal) permModal.querySelector('.rec-oauth-modal__backdrop')?.addEventListener('click', closePermModal);

  if (permProceed) {
    permProceed.addEventListener('click', async () => {
      const provider = _pendingProvider;
      if (!provider) return;
      permProceed.disabled = true;
      permProceed.textContent = 'Redirecting...';

      try {
        const res = await fetch(WEAR_API + '?action=auth_url&provider=' + encodeURIComponent(provider));
        const json = await res.json();
        if (!json.success || !json.auth_url) throw new Error(json.error || 'Could not start connection');
        closePermModal();
        window.location.href = json.auth_url;
      } catch (err) {
        showRecToast('Connection error');
        permProceed.disabled = false;
        permProceed.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> Authorize &amp; Connect';
      }
    });
  }

  // ══════════════════════════ MANUAL SYNC ══════════════════════════

  if (syncBtn) {
    syncBtn.addEventListener('click', async () => {
      syncBtn.disabled = true;
      syncBtn.textContent = 'Syncing...';
      try {
        const res = await fetch(WEAR_API + '?action=sync');
        const json = await res.json();
        if (!json.success) throw new Error(json.error || 'Sync failed');
        showRecToast(json.message || 'Synced!');
        await Promise.all([loadWearableProviders(), loadWearableStatus(), loadTodayData()]);
      } catch (err) {
        showRecToast('Sync error');
      } finally {
        syncBtn.disabled = false;
        syncBtn.innerHTML = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M23 4v6h-6"/><path d="M1 20v-6h6"/><path d="M3.51 9a9 9 0 0114.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0020.49 15"/></svg> Sync';
      }
    });
  }

  // ══════════════════════════ SYNC FREQUENCY ══════════════════════════

  if (syncFreqSel) {
    syncFreqSel.addEventListener('change', async () => {
      const provider = syncFreqSel.dataset.provider;
      const minutes = parseInt(syncFreqSel.value, 10);
      if (!provider) return;
      try {
        await fetch(WEAR_API, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'set_frequency', provider, minutes, csrf_token: getCsrfToken() }),
        });
        showRecToast('Sync every ' + minutes + ' min');
      } catch (_) {}
    });
  }

  // ══════════════════════════ HELPERS ══════════════════════════

  function getGroupVal(name) {
    const g = document.querySelector(`.rec-btn-group[data-name="${name}"]`);
    return g ? g.dataset.value : '3';
  }

  function setGroupVal(name, value) {
    const g = document.querySelector(`.rec-btn-group[data-name="${name}"]`);
    if (!g) return;
    g.querySelectorAll('button').forEach((b) => b.classList.toggle('active', b.dataset.val === String(value)));
    g.dataset.value = String(value);
  }

  function fmtNum(n) {
    if (n == null) return '—';
    return n >= 1000 ? (n / 1000).toFixed(1) + 'k' : String(n);
  }

  function timeAgo(iso) {
    if (!iso) return 'never';
    const diff = Math.floor((Date.now() - new Date(iso).getTime()) / 1000);
    if (diff < 60) return 'just now';
    if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
    if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
    return Math.floor(diff / 86400) + 'd ago';
  }

  function esc(str) {
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
  }

  function showRecToast(msg) {
    const t = document.getElementById('auraToast');
    if (!t) return;
    t.innerHTML = msg;
    t.classList.add('show');
    clearTimeout(showRecToast._t);
    showRecToast._t = setTimeout(() => t.classList.remove('show'), 4000);
  }
})();
