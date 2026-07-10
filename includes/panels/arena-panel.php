<?php
declare(strict_types=1);
/** @var int $userId */
require_once __DIR__ . '/../arena.php';

ensureDailyChallenges();
$arenaChallenges = getActiveChallenges();
$arenaMembers = getGlobalCommunityMembers(40);
$arenaAttempt = getUserActiveAttempt($userId);
$arenaInvites = getRecentInvites($userId);
?>
<section class="dash-panel" id="panel-arena">
  <div class="panel-head">
    <div>
      <h2>AuraFit Arena</h2>
      <p>Global community challenges — invite friends, join AI tasks, track reps live.</p>
    </div>
    <div class="panel-head__badge panel-head__badge--gold">Live</div>
  </div>

  <div class="arena-grid">
  <!-- Active session -->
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

  <!-- Invite friends -->
  <div class="arena-card arena-card--invite">
    <h3>Invite Friends</h3>
    <p>Send a friend your AuraFit invite link and train together in the Arena.</p>
    <form class="arena-invite-form" id="arenaInviteForm">
      <input type="email" name="email" placeholder="friend@email.com" required autocomplete="email">
      <button type="submit" class="btn btn--primary btn--sm">Send Invite</button>
    </form>
    <ul class="arena-invite-list" id="arenaInviteList">
      <?php foreach ($arenaInvites as $inv): ?>
      <li>
        <span><?= escape($inv['friend_email']) ?></span>
        <code><?= escape($inv['invite_code']) ?></code>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>

  <!-- AI Challenges -->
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

  <!-- Global community -->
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
  </div>
</section>
