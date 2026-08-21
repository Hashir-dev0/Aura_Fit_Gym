<?php
declare(strict_types=1);
/** @var int $userId */
require_once __DIR__ . '/../arena.php';

ensureDailyChallenges();
$arenaChallenges = getActiveChallenges();
$arenaMembers = getGlobalCommunityMembers(40);
$arenaAttempt = getUserActiveAttempt($userId);
?>
<section class="dash-panel" id="panel-arena">
  <div class="panel-head">
    <div>
      <h2>AuraFit Arena</h2>
      <p>Global community challenges — join AI tasks, battle peers live, track reps.</p>
    </div>
    <div class="panel-head__badge panel-head__badge--gold">Live</div>
  </div>

  <div class="arena-grid">
    <!-- Active session banner -->
    <div class="arena-session" id="arenaSession" <?= $arenaAttempt ? '' : 'hidden' ?>>
      <div class="arena-session__head">
        <span class="arena-session__live">LIVE</span>
        <h3 id="arenaSessionTitle"><?= escape($arenaAttempt['title'] ?? 'Challenge') ?></h3>
        <p id="arenaSessionMeta">
          <?= $arenaAttempt ? escape((int)$arenaAttempt['reps_completed'] . ' / ' . (int)$arenaAttempt['target_reps'] . ' reps') : '' ?>
        </p>
      </div>
      <div class="arena-timer" id="arenaTimer" aria-live="polite">
        <?= $arenaAttempt ? escape(formatTimerClock((int)($arenaAttempt['remaining_seconds'] ?? 0))) : '00:00' ?>
      </div>
      <div class="arena-rep-bar">
        <div class="arena-rep-bar__track">
          <span id="arenaRepFill" style="width:<?= $arenaAttempt ? min(100, (int)round((int)$arenaAttempt['reps_completed'] / max(1, (int)$arenaAttempt['target_reps']) * 100)) : 0 ?>%"></span>
        </div>
        <span id="arenaRepCount"><?= (int)($arenaAttempt['reps_completed'] ?? 0) ?></span>
      </div>
      <div class="arena-session__actions">
        <button type="button" class="btn btn--primary btn--lg arena-rep-btn" id="arenaRepBtn">+1 Rep</button>
        <button type="button" class="btn btn--outline" id="arenaFinishBtn">Finish</button>
      </div>
      <input type="hidden" id="arenaAttemptId" value="<?= (int)($arenaAttempt['id'] ?? 0) ?>">
      <input type="hidden" id="arenaTargetReps" value="<?= (int)($arenaAttempt['target_reps'] ?? 0) ?>">
      <input type="hidden" id="arenaDurationSec" value="<?= (int)($arenaAttempt['duration_seconds'] ?? 0) ?>">
      <input type="hidden" id="arenaStartedAt" value="<?= escape($arenaAttempt['started_at'] ?? '') ?>">
    </div>

    <!-- ROW 1 - LEFT: AI Global Challenges -->
    <div class="arena-card arena-card--challenges">
      <h3>AI Global Challenges</h3>
      <p class="arena-card__sub">New tasks generated daily for the whole community.</p>
      <div class="arena-challenge-list" id="arenaChallengeList">
        <?php foreach ($arenaChallenges as $ch): ?>
        <article class="arena-challenge" data-challenge-id="<?= (int)$ch['id'] ?>">
          <div class="arena-challenge__top">
            <span class="arena-challenge__type"><?= escape(ucfirst($ch['exercise_type'])) ?></span>
            <span class="arena-challenge__meta"><?= (int)$ch['target_reps'] ?> reps · <?= escape($ch['duration_label']) ?></span>
          </div>
          <h4><?= escape($ch['title']) ?></h4>
          <p><?= escape($ch['description']) ?></p>
          <div class="arena-challenge__foot">
            <span><?= (int)$ch['participant_count'] ?> athletes joined</span>
            <button type="button" class="btn btn--primary btn--sm arena-start-btn" data-challenge-id="<?= (int)$ch['id'] ?>">
              Start Challenge
            </button>
          </div>
        </article>
        <?php endforeach; ?>
        <?php if (empty($arenaChallenges)): ?>
        <p class="arena-empty">No active challenges — check back soon.</p>
        <?php endif; ?>
      </div>
    </div>

    <!-- ROW 1 - RIGHT: Your Arena Performance -->
    <div class="arena-card arena-card--stats">
      <h3>Your Arena Performance</h3>
      <p class="arena-card__sub">Live community standings & daily activity tracking.</p>
      
      <div class="arena-stats-grid">
        <div class="arena-stat-box">
          <span>Global Rank</span>
          <strong>#12</strong>
          <small>Top 15% worldwide</small>
        </div>
        <div class="arena-stat-box">
          <span>AuraPoints</span>
          <strong>0 PTS</strong>
          <small>Rank progression level</small>
        </div>
        <div class="arena-stat-box">
          <span>Daily Streak</span>
          <strong>0 Days</strong>
          <small>Keep momentum going</small>
        </div>
        <div class="arena-stat-box">
          <span>Arena Tier</span>
          <strong style="color: var(--accent);">PRO ATHLETE</strong>
          <small>AI Form Verified</small>
        </div>
      </div>

      <div class="arena-performance-progress">
        <div class="arena-perf-head">
          <span>Weekly Rep Goal</span>
          <strong>0 / 500 Reps</strong>
        </div>
        <div class="arena-perf-track">
          <span style="width: 0%"></span>
        </div>
      </div>
    </div>

    <!-- ROW 2 - FULL WIDTH: 1v1 WebRTC Pose Battle Lobby -->
    <div class="arena-card arena-card--battle">
      <div class="battle-head">
        <span class="battle-badge"><?= icon('zap', 14) ?> MULTIPLAYER ARENA</span>
        <h3>1v1 Live Pose Battle</h3>
        <p class="arena-card__sub">Host or join a real-time multiplayer video training match using secure WebRTC signaling.</p>
      </div>

      <div class="battle-lobby-controls">
        <!-- Host setup -->
        <div class="battle-box">
          <h4>Host a Match</h4>
          <p>Generate a unique battle code to share with a partner.</p>
          <button type="button" class="btn btn--primary btn--sm" id="btnHostBattle">
            Create Room
          </button>
          <div id="hostCodeArea" class="battle-code-area" style="display: none;">
            <span>Room Code</span>
            <strong id="lblRoomCode">—</strong>
            <span class="battle-waiting">Waiting for partner...</span>
          </div>
        </div>

        <!-- Guest join -->
        <div class="battle-box">
          <h4>Join a Match</h4>
          <p>Enter your partner's Room Code to establish a live WebRTC link.</p>
          <div class="battle-join-row">
            <input type="text" id="txtRoomCode" placeholder="CODE-XYZ" autocomplete="off">
            <button type="button" class="btn btn--outline btn--sm" id="btnJoinBattle">Join</button>
          </div>
        </div>
      </div>

      <!-- Active Battle Video Stage -->
      <div id="battleStage" class="battle-stage" style="display: none;">
        <h4 class="battle-stage__title">1v1 Live Arena Stage</h4>
        <div class="battle-stage__grid">
          <div class="battle-video-wrap">
            <span class="battle-video-label">You (Local)</span>
            <div class="battle-video-box">
              <video id="localBattleVideo" playsinline muted autoplay></video>
              <div class="battle-stream-tag">Local Pose Stream</div>
            </div>
          </div>
          <div class="battle-video-wrap">
            <span class="battle-video-label">Opponent (Remote)</span>
            <div class="battle-video-box">
              <video id="remoteBattleVideo" playsinline autoplay></video>
              <div class="battle-stream-tag">Peer Connection</div>
            </div>
          </div>
        </div>
        <button type="button" class="btn btn--outline btn--sm btn-leave-battle" id="btnLeaveBattle">
          Leave Room
        </button>
      </div>
    </div>

    <!-- ROW 3 - LEFT: Global Athletes Leaderboard -->
    <div class="arena-card arena-card--global">
      <h3>Global Athletes</h3>
      <p class="arena-card__sub">Everyone on AuraFit — demo athletes & members worldwide.</p>
      <div class="arena-global-list" id="arenaGlobalList">
        <?php foreach ($arenaMembers as $m):
          $isMe = (int)$m['user_id'] === $userId;
        ?>
        <div class="arena-member <?= $isMe ? 'is-me' : '' ?> <?= !empty($m['is_demo']) ? 'is-demo' : '' ?>">
          <div class="arena-member__avatar"><?= escape($m['initials']) ?></div>
          <div class="arena-member__info">
            <strong><?= escape($m['full_name']) ?><?= $isMe ? ' (You)' : '' ?></strong>
            <span><?= escape($m['goal_label']) ?> · <?= (int)$m['today_pct'] ?>% today</span>
            <?php if (!empty($m['active_challenge'])): ?>
            <span class="arena-member__live">In: <?= escape($m['active_challenge']) ?></span>
            <?php endif; ?>
          </div>
          <div class="arena-member__stats">
            <span><?= (int)$m['total_points'] ?> pts</span>
            <span><?= (int)$m['streak_days'] ?> <?= icon('flame', 12, 'lb-flame-icon') ?></span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- ROW 3 - RIGHT: Arena Rules & Rewards -->
    <div class="arena-card arena-card--rules">
      <h3>Arena Rules & Rewards</h3>
      <p class="arena-card__sub">Earn AuraPoints, climb global ranks, and unlock exclusive badges.</p>

      <div class="arena-rules-list">
        <div class="arena-rule-card">
          <div class="arena-rule-card__icon">
            <?= icon('flame', 20) ?>
          </div>
          <div class="arena-rule-card__content">
            <h4>Daily AI Challenges</h4>
            <p>Complete daily rep targets to earn +50 AuraPoints & boost your streak.</p>
          </div>
        </div>

        <div class="arena-rule-card">
          <div class="arena-rule-card__icon">
            <?= icon('zap', 20) ?>
          </div>
          <div class="arena-rule-card__content">
            <h4>1v1 Live Pose Battle</h4>
            <p>Challenge a friend in real-time WebRTC pose tracking for +100 bonus points.</p>
          </div>
        </div>

        <div class="arena-rule-card">
          <div class="arena-rule-card__icon">
            <?= icon('trophy', 20) ?>
          </div>
          <div class="arena-rule-card__content">
            <h4>Global Leaderboard Ranks</h4>
            <p>Top 3 athletes each week receive gold profile badges and custom gym titles.</p>
          </div>
        </div>

        <div class="arena-rule-card">
          <div class="arena-rule-card__icon">
            <?= icon('progress', 20) ?>
          </div>
          <div class="arena-rule-card__content">
            <h4>Form Accuracy Multiplier</h4>
            <p>Maintain &gt;85% posture precision with AI Form Correction to double rep points.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
