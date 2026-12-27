<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="hero">
  <div>
    <h1>Parcels</h1>
    <p class="sub">Parcels across all farms.</p>
  </div>
  <?php if ($canWrite): ?>
    <div class="btns"><a class="btn btn-primary" href="index.php?action=admin_parcelle_add">Add parcel</a></div>
  <?php endif; ?>
</section>

<section class="card">
  <div class="tbl-wrap">
    <table class="tbl">
      <thead><tr><th>#</th><th>CONTENT</th><th>FARM</th><th>FARMER</th><th>SIZE (HA)</th><th></th></tr></thead>
      <tbody>
        <?php if (!$parcels): ?>
          <tr><td colspan="6" class="muted">No parcels yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($parcels as $i => $row): ?>
          <tr style="--i:<?= (int) $i ?>">
            <td><?= (int) $row['id_parc'] ?></td>
            <td><b><?= $esc($row['content_parc']) ?></b></td>
            <td><?= $esc($row['adresse']) ?><small><?= (int) $row['taille_exp'] ?> ha total</small></td>
            <td><?= $esc($row['username']) ?><small><?= $esc($row['email']) ?></small></td>
            <td class="num"><?= (int) $row['taille_parc'] ?></td>
            <td>
              <?php if ($canWrite): ?>
                <div class="btns">
                  <a class="btn btn-outline btn-sm" href="index.php?action=admin_parcelle_edit&amp;id=<?= (int) $row['id_parc'] ?>">Edit</a>
                  <?php $kind = 'parcel'; $rowId = (int) $row['id_parc']; $name = $row['content_parc']; require __DIR__ . '/_delete.php'; ?>
                </div>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
