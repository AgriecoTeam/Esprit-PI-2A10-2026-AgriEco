<?php
declare(strict_types=1);
/** @var string $status @var array $rows @var int $page @var int $pages @var int $total @var array $totals @var bool $canWrite @var string $csrf */
$dt   = static fn (float $v): string => number_format($v, 2, ',', "\u{202F}") . ' DT';
$rate = static fn (float $v): string => rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',') . '%';
$url  = static fn (string $s, int $p): string => 'index.php?action=admin_money&status=' . $s . '&page=' . $p;
$all  = $totals['paid']['n'] + $totals['pending']['n'] + $totals['refunded']['n'];
$tabs = [
    'all'      => ['All', $all],
    'paid'     => ['Paid', $totals['paid']['n']],
    'pending'  => ['Pending', $totals['pending']['n']],
    'refunded' => ['Refunded', $totals['refunded']['n']],
];
?>
<section class="hero">
  <div>
    <h1>Money</h1>
    <p class="sub">Ticket payments and the platform commission taken on each paid event.</p>
  </div>
  <div class="btns">
    <a class="btn" href="index.php?action=admin"><svg class="i"><use href="#home"/></svg>Overview</a>
  </div>
</section>

<section class="kpis" style="margin-top:0">
  <article class="card">
    <div class="kpi-h"><span class="kpi-i"><svg class="i" style="width:17px;height:17px"><use href="#dollar"/></svg></span>Commission earned</div>
    <div class="kpi-v"><?= $esc($dt($totals['paid']['commission'])) ?></div>
    <p class="muted"><?= (int) $totals['paid']['n'] ?> paid tickets · <?= $esc($dt($totals['paid']['gross'])) ?> gross</p>
  </article>
  <article class="card">
    <div class="kpi-h"><span class="kpi-i"><svg class="i" style="width:17px;height:17px"><use href="#check"/></svg></span>Pending commission</div>
    <div class="kpi-v"><?= $esc($dt($totals['pending']['commission'])) ?></div>
    <p class="muted"><?= (int) $totals['pending']['n'] ?> payments waiting</p>
  </article>
  <article class="card">
    <div class="kpi-h"><span class="kpi-i"><svg class="i" style="width:17px;height:17px"><use href="#trend"/></svg></span>Refunded</div>
    <div class="kpi-v"><?= $esc($dt($totals['refunded']['commission'])) ?></div>
    <p class="muted"><?= (int) $totals['refunded']['n'] ?> refunded tickets</p>
  </article>
</section>

<section class="card" style="margin-top:20px">
  <div class="head">
    <div class="seg" role="group" aria-label="Payment status">
      <?php foreach ($tabs as $k => [$label, $n]): ?>
        <a href="<?= $esc($url($k, 1)) ?>" class="<?= $status === $k ? 'on' : '' ?>"<?= $status === $k ? ' aria-current="true"' : '' ?>>
          <?= $esc($label) ?> <small><?= (int) $n ?></small>
        </a>
      <?php endforeach; ?>
    </div>
    <p class="muted"><?= (int) $total ?> result<?= $total === 1 ? '' : 's' ?></p>
  </div>

  <div class="tbl-wrap">
    <table class="tbl">
      <thead>
        <tr>
          <th>#</th><th>EVENT</th><th>BUYER</th>
          <th class="num">TICKET</th><th class="num">RATE</th><th class="num">COMMISSION</th><th class="num">ORGANIZER NET</th>
          <th>STATUS</th><th>PAID AT</th><th></th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="10" class="muted" style="text-align:center;padding:32px">No payments for this filter.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $i => $r): ?>
          <tr style="--i:<?= (int) $i ?>">
            <td class="num"><?= (int) $r['id'] ?></td>
            <td><b><?= $esc($r['event_title']) ?></b><small><?= $esc($r['governorate'] ?? '') ?></small></td>
            <td><?= $esc($r['buyer_name']) ?><small><?= $esc($r['buyer_email']) ?></small></td>
            <td class="num"><?= $esc($dt((float) $r['ticket_price'])) ?></td>
            <td class="num"><?= $esc($rate((float) $r['commission_rate'])) ?></td>
            <td class="num"><?= $esc($dt((float) $r['commission_amount'])) ?></td>
            <td class="num"><?= $esc($dt((float) $r['organizer_net'])) ?></td>
            <td><span class="st <?= $esc($r['payment_status']) ?>"><?= $esc(ucfirst((string) $r['payment_status'])) ?></span></td>
            <td><?= $r['paid_at'] ? $esc(date('d/m/Y H:i', (int) strtotime((string) $r['paid_at']))) : '—' ?></td>
            <td>
              <?php if ($r['payment_status'] === 'pending' && $canWrite): ?>
                <form method="post" action="index.php?action=admin_money_mark_paid" novalidate>
                  <input type="hidden" name="csrf_token" value="<?= $esc($csrf) ?>">
                  <input type="hidden" name="payment_id" value="<?= (int) $r['id'] ?>">
                  <input type="hidden" name="return_status" value="<?= $esc($status) ?>">
                  <input type="hidden" name="return_page" value="<?= (int) $page ?>">
                  <button class="btn primary sm" type="submit"><svg class="i" style="width:16px;height:16px"><use href="#check"/></svg>Mark as paid</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($pages > 1): ?>
    <nav class="pager" aria-label="Pagination">
      <?php if ($page > 1): ?><a href="<?= $esc($url($status, $page - 1)) ?>" aria-label="Previous page"><svg class="i"><use href="#left"/></svg></a><?php endif; ?>
      <?php for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++): ?>
        <?php if ($p === $page): ?><span class="on" aria-current="page"><?= $p ?></span>
        <?php else: ?><a href="<?= $esc($url($status, $p)) ?>"><?= $p ?></a><?php endif; ?>
      <?php endfor; ?>
      <?php if ($page < $pages): ?><a href="<?= $esc($url($status, $page + 1)) ?>" aria-label="Next page"><svg class="i"><use href="#right"/></svg></a><?php endif; ?>
    </nav>
  <?php endif; ?>
</section>
