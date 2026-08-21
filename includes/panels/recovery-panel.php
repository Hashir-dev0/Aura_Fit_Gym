<!-- Recovery & Readiness Panel — Premium Redesigned -->
<section class="dash-panel" id="panel-recovery">

  <!-- ═══ 1. HERO: Readiness + Recovery + Status ═══ -->
  <div class="rec-hero" id="recHero">
    <div class="rec-hero__rings">
      <!-- Primary: Readiness -->
      <div class="rec-hero__main-ring">
        <div class="rec-score-ring rec-score-ring--lg">
          <svg class="rec-ring" viewBox="0 0 120 120">
            <circle class="rec-ring__bg" cx="60" cy="60" r="52"/>
            <circle class="rec-ring__fill" cx="60" cy="60" r="52" id="recRingFill"/>
          </svg>
          <div class="rec-score-ring__inner">
            <span class="rec-score-num" id="recReadinessNum">—</span>
            <span class="rec-score-label">Readiness</span>
          </div>
        </div>
        <p class="rec-status-text" id="recStatusText">Submit your check-in</p>
      </div>

      <!-- Secondary: Recovery -->
      <div class="rec-hero__sub-ring">
        <div class="rec-score-ring rec-score-ring--sm">
          <svg class="rec-ring" viewBox="0 0 120 120">
            <circle class="rec-ring__bg" cx="60" cy="60" r="52"/>
            <circle class="rec-ring__fill rec-ring__fill--recovery" cx="60" cy="60" r="52" id="recRecoveryRing"/>
          </svg>
          <div class="rec-score-ring__inner">
            <span class="rec-score-num rec-score-num--sm" id="recRecoveryNum">—</span>
            <span class="rec-score-label">Recovery</span>
          </div>
        </div>
      </div>
    </div>

    <div class="rec-hero__badge" id="recStatusBadge">—</div>
  </div>

  <!-- ═══ 2. AI DAILY INSIGHT ═══ -->
  <div class="rec-daily-insight" id="recDailyInsight">
    <div class="rec-daily-insight__icon"><?= icon('zap', 20) ?></div>
    <div class="rec-daily-insight__body">
      <strong>Today's Insight</strong>
      <p id="recDailyInsightText">Analyzing your recovery data...</p>
    </div>
  </div>

  <!-- ═══ 3. QUICK CHECK-IN ═══ -->
  <div class="rec-checkin-card" id="recCheckinCard">
    <h3><?= icon('recovery', 18) ?> Quick Check-in</h3>
    <p class="rec-checkin-sub">How are you feeling today?</p>

    <form id="recCheckinForm" class="rec-checkin-form" novalidate>
      <div class="rec-field">
        <label for="recSleepHours">Sleep Hours</label>
        <div class="rec-slider-row">
          <input type="range" id="recSleepHours" name="sleep_hours" min="0" max="12" step="0.5" value="7">
          <span class="rec-range-val" id="recSleepHoursVal">7h</span>
        </div>
      </div>

      <div class="rec-field">
        <label>Energy Level</label>
        <div class="rec-btn-group" data-name="energy_level" data-value="3">
          <button type="button" data-val="1">1</button>
          <button type="button" data-val="2">2</button>
          <button type="button" data-val="3" class="active">3</button>
          <button type="button" data-val="4">4</button>
          <button type="button" data-val="5">5</button>
        </div>
      </div>

      <div class="rec-field">
        <label>Muscle Soreness</label>
        <div class="rec-btn-group" data-name="soreness_level" data-value="3">
          <button type="button" data-val="1">1</button>
          <button type="button" data-val="2">2</button>
          <button type="button" data-val="3" class="active">3</button>
          <button type="button" data-val="4">4</button>
          <button type="button" data-val="5">5</button>
        </div>
      </div>

      <!-- Advanced inputs (hidden by default) -->
      <div class="rec-advanced-fields" id="recAdvancedFields" hidden>
        <div class="rec-field">
          <label>Sleep Quality (1–5)</label>
          <div class="rec-btn-group" data-name="sleep_quality" data-value="3">
            <button type="button" data-val="1">1</button>
            <button type="button" data-val="2">2</button>
            <button type="button" data-val="3" class="active">3</button>
            <button type="button" data-val="4">4</button>
            <button type="button" data-val="5">5</button>
          </div>
        </div>
        <div class="rec-field">
          <label>Stress Level (1–5)</label>
          <div class="rec-btn-group" data-name="stress_level" data-value="3">
            <button type="button" data-val="1">1</button>
            <button type="button" data-val="2">2</button>
            <button type="button" data-val="3" class="active">3</button>
            <button type="button" data-val="4">4</button>
            <button type="button" data-val="5">5</button>
          </div>
        </div>
        <div class="rec-field">
          <label>Previous Workout Intensity (1–5)</label>
          <div class="rec-btn-group" data-name="previous_intensity" data-value="3">
            <button type="button" data-val="1">1</button>
            <button type="button" data-val="2">2</button>
            <button type="button" data-val="3" class="active">3</button>
            <button type="button" data-val="4">4</button>
            <button type="button" data-val="5">5</button>
          </div>
        </div>
      </div>

      <button type="button" class="rec-advanced-toggle" id="recAdvancedToggle">
        Advanced Mode
        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M6 9l6 6 6-6"/></svg>
      </button>

      <button type="submit" class="rec-submit-btn" id="recSubmitBtn">
        <?= icon('zap', 16) ?> Update Readiness
      </button>
    </form>
  </div>

  <!-- ═══ 4. CONNECTED HEALTH DEVICES ═══ -->
  <div class="rec-wearables-section" id="recWearablesSection">
    <div class="rec-wearables-header">
      <h3><?= icon('watch', 18) ?> Connected Health Devices</h3>
    </div>

    <!-- Clean Empty State (shown when no devices) -->
    <div class="rec-devices-empty" id="recDevicesEmpty">
      <div class="rec-devices-empty__icon"><?= icon('watch', 32) ?></div>
      <strong>No wearable connected</strong>
      <p>Connect a device to improve accuracy</p>
      <button type="button" class="rec-devices-empty__btn" id="recAddDeviceBtn">Connect Device</button>
      <button type="button" class="rec-sim-btn" id="recSimulatorBtn" title="Populate realistic demo biometrics without a real wearable">
        ⚡ Simulate Smartwatch Data
      </button>
    </div>

    <!-- Device List (shown when at least 1 connected) -->
    <div class="rec-device-list" id="recDeviceList" hidden></div>

    <!-- Live Synced Metrics (compact row, shown when device active) -->
    <div class="rec-live-sync" id="recLiveSync" hidden>
      <div class="rec-live-sync__head">
        <span class="rec-live-sync__title"><?= icon('heart', 14) ?> Live Data</span>
        <div class="rec-live-sync__meta">
          <span class="rec-sync-time" id="recSyncTime">—</span>
          <button type="button" class="rec-sync-btn" id="recSyncBtn">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M23 4v6h-6"/><path d="M1 20v-6h6"/><path d="M3.51 9a9 9 0 0114.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0020.49 15"/></svg>
            Sync
          </button>
        </div>
      </div>
      <div class="rec-live-metrics" id="recLiveMetrics">
        <div class="rec-metric">
          <span class="rec-metric__icon"><?= icon('heart', 16) ?></span>
          <div class="rec-metric__body">
            <strong id="recMetricRHR">—</strong>
            <span>RHR</span>
          </div>
        </div>
        <div class="rec-metric">
          <span class="rec-metric__icon rec-metric__icon--hrv"><?= icon('recovery', 16) ?></span>
          <div class="rec-metric__body">
            <strong id="recMetricHRV">—</strong>
            <span>HRV</span>
          </div>
        </div>
        <div class="rec-metric">
          <span class="rec-metric__icon rec-metric__icon--sleep"><?= icon('clock', 16) ?></span>
          <div class="rec-metric__body">
            <strong id="recMetricSleep">—</strong>
            <span>Sleep</span>
          </div>
        </div>
        <div class="rec-metric">
          <span class="rec-metric__icon rec-metric__icon--steps"><?= icon('progress', 16) ?></span>
          <div class="rec-metric__body">
            <strong id="recMetricSteps">—</strong>
            <span>Steps</span>
          </div>
        </div>
        <div class="rec-metric">
          <span class="rec-metric__icon rec-metric__icon--cal"><?= icon('zap', 16) ?></span>
          <div class="rec-metric__body">
            <strong id="recMetricCal">—</strong>
            <span>Calories</span>
          </div>
        </div>
      </div>
      <div class="rec-live-sync__freq" id="recSyncFreqWrap">
        <span>Sync every:</span>
        <select id="recSyncFreq" class="rec-sync-freq-select">
          <option value="15" selected>15 min</option>
          <option value="30">30 min</option>
          <option value="60">1 hour</option>
        </select>
      </div>
    </div>

    <!-- Device Picker Modal -->
    <div class="rec-oauth-modal" id="recOauthModal" hidden>
      <div class="rec-oauth-modal__backdrop"></div>
      <div class="rec-oauth-modal__content">
        <div class="rec-oauth-modal__head">
          <h4 id="recOauthTitle">Connect Device</h4>
          <button type="button" class="rec-oauth-modal__close" id="recOauthClose">&times;</button>
        </div>
        <div class="rec-oauth-modal__body">
          <p class="rec-oauth-modal__desc">Choose a device to connect:</p>
          <div class="rec-device-picker" id="recDevicePicker"></div>
          <p class="rec-oauth-modal__secure"><?= icon('shield', 14) ?> Encrypted &amp; secure. Revoke anytime.</p>
        </div>
      </div>
    </div>

    <!-- Permission Modal (after picking a device) -->
    <div class="rec-oauth-modal" id="recPermModal" hidden>
      <div class="rec-oauth-modal__backdrop"></div>
      <div class="rec-oauth-modal__content">
        <div class="rec-oauth-modal__head">
          <h4 id="recPermTitle">Grant Permissions</h4>
          <button type="button" class="rec-oauth-modal__close" id="recPermClose">&times;</button>
        </div>
        <div class="rec-oauth-modal__body">
          <p class="rec-oauth-modal__desc">Allow access to your health data:</p>
          <ul class="rec-oauth-perms">
            <li><?= icon('heart', 14) ?> Heart Rate &amp; HRV</li>
            <li><?= icon('clock', 14) ?> Sleep Duration</li>
            <li><?= icon('progress', 14) ?> Activity &amp; Steps</li>
            <li><?= icon('zap', 14) ?> Calories Burned</li>
          </ul>
          <p class="rec-oauth-modal__secure"><?= icon('shield', 14) ?> Connection is encrypted and secure.</p>
        </div>
        <div class="rec-oauth-modal__foot">
          <button type="button" class="rec-oauth-proceed-btn" id="recOauthProceed">
            <?= icon('shield', 16) ?> Authorize &amp; Connect
          </button>
          <button type="button" class="rec-oauth-cancel-btn" id="recOauthCancel">Cancel</button>
        </div>
      </div>
    </div>

    <!-- Success Banner -->
    <div class="rec-connect-success" id="recConnectSuccess" hidden>
      <div class="rec-connect-success__inner">
        <span class="rec-connect-success__check">&#10003;</span>
        <div>
          <strong id="recConnectProvName">Device</strong> connected!
          <span>Syncing your health data...</span>
        </div>
      </div>
    </div>
  </div>

  <!-- ═══ 5. AI INSIGHTS (Max 3 cards) ═══ -->
  <div class="rec-insights-section" id="recInsightsCard">
    <h3><?= icon('zap', 18) ?> Insights</h3>
    <div class="rec-insights-grid" id="recInsightsList">
      <div class="rec-insight-card rec-insight-card--loading">Analyzing patterns...</div>
    </div>
  </div>

</section>
