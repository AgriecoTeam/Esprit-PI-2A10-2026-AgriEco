<?php
declare(strict_types=1);
/** @var array $summary @var array $overview @var string $firstName */
$plural = static fn (int $n, string $one, string $many): string => $n . ' ' . ($n === 1 ? $one : $many);
$dt     = static fn (float $v): string => number_format($v, 0, ',', "\u{202F}") . ' DT';
$g      = $overview['gauge'];
$json   = json_encode($overview, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
?>
<section class="hero">
  <div>
    <div class="date" id="bo-date"></div>
    <h1 id="bo-hello" data-name="<?= $esc($firstName) ?>">Welcome, <?= $esc($firstName) ?></h1>
    <p class="sub">
      <?= $esc($plural((int) $summary['moderation'], 'event awaits moderation', 'events await moderation')) ?>,
      <?= $esc($plural((int) $summary['today'], 'event today', 'events today')) ?> and
      <?= $esc($plural((int) $summary['payments'], 'pending payment', 'pending payments')) ?>.
    </p>
  </div>
  <div class="btns">
    <a class="btn" href="index.php?action=admin_calendar"><svg class="i"><use href="#cal"/></svg>Calendar</a>
    <a class="btn primary" href="index.php?action=admin_money&amp;status=pending"><svg class="i"><use href="#dollar"/></svg>Review payments</a>
  </div>
</section>

<section class="grid">
  <article class="card">
    <div class="head">
      <div>
        <div class="eyebrow" id="eyebrow">COMMISSION THIS MONTH</div>
        <div class="big"><span id="total"></span><span class="delta" id="delta"></span></div>
        <div class="muted" id="sum"></div>
      </div>
      <div class="seg" id="metric" role="group" aria-label="Chart metric">
        <button type="button" class="on" data-metric="commission">Commission</button>
        <button type="button" data-metric="tickets">Tickets</button>
      </div>
    </div>
    <div class="chips" id="chips" role="group" aria-label="Governorate"></div>
    <svg id="chart" viewBox="0 0 700 240" role="img" aria-label="Commission and tickets by month"></svg>
  </article>

  <article class="card">
    <h3 style="font-weight:600">Monthly target</h3>
    <p class="muted">Commission against the <?= $esc($dt((float) $g['target'])) ?> goal</p>
    <div class="gauge">
      <svg viewBox="0 0 240 135">
        <defs><linearGradient id="boGauge" x1="0" x2="1"><stop offset="0" stop-color="#52b788"/><stop offset="1" stop-color="#f0c27a"/></linearGradient></defs>
        <path class="track" d="M20 120A100 100 0 0 1 220 120" fill="none" stroke-width="16" stroke-linecap="round"/>
        <path class="fill" id="fill" d="M20 120A100 100 0 0 1 220 120" fill="none" stroke-width="16" stroke-linecap="round" pathLength="100" stroke-dasharray="0 100"/>
      </svg>
      <div class="val" id="pct">0%</div>
    </div>
    <?php $ahead = (float) $g['ahead']; ?>
    <div class="ahead<?= $ahead < 0 ? ' behind' : '' ?>">
      <?= $esc($dt(abs($ahead))) ?> <?= $ahead >= 0 ? 'ahead of' : 'behind' ?> pace for this date
    </div>
    <div class="mini">
      <div><b><?= $esc($dt((float) $g['still'])) ?></b><small>Still to go</small></div>
      <div><b><?= $esc($dt((float) $g['perDay'])) ?></b><small>Needed per day</small></div>
      <div><b><?= $esc($dt((float) $g['pace'])) ?></b><small>At this pace</small></div>
    </div>
  </article>
</section>

<section class="kpis" id="kpis"></section>

<script type="application/json" id="bo-overview"><?= $json ?></script>
<script src="assets/js/admin-overview.js" defer></script>
