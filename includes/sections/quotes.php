<?php
declare(strict_types=1);
require_once __DIR__ . '/../quotes.php';
$quotes = gymQuotes();
?>
<section class="aura-quotes" id="quotes" aria-label="Motivation quotes">
  <div class="container">
    <div class="aura-quotes__header reveal">
      <span class="section__eyebrow">Aura Mindset</span>
      <h2 class="section__title">WORDS THAT <span class="text-accent">FUEL</span> YOU</h2>
    </div>
    <div class="aura-quotes__grid">
      <?php foreach (array_slice($quotes, 0, 3) as $quote): ?>
      <blockquote class="aura-quote reveal">
        <span class="aura-quote__mark" aria-hidden="true">&ldquo;</span>
        <p class="aura-quote__text"><?= escape($quote['text']) ?></p>
        <footer class="aura-quote__author">— <?= escape($quote['author']) ?></footer>
      </blockquote>
      <?php endforeach; ?>
    </div>
    <div class="aura-quotes__ticker reveal" aria-live="polite">
      <span class="aura-quotes__ticker-label">Daily drive</span>
      <p class="aura-quotes__ticker-text" id="quoteTicker">
        <?= escape($quotes[0]['text']) ?>
      </p>
    </div>
  </div>
</section>
<script type="application/json" id="auraQuotesData"><?= json_encode($quotes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
