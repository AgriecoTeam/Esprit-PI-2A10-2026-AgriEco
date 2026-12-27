<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="hero">
  <div>
    <h1>Farms</h1>
    <p class="sub">Every farm on the platform and its owner.</p>
  </div>
  <?php if ($canWrite): ?>
    <div class="btns"><a class="btn btn-primary" href="index.php?action=admin_exploitation_add">Add farm</a></div>
  <?php endif; ?>
</section>

<section class="card">
  <div class="tbl-wrap">
    <table class="tbl">
      <thead><tr><th>#</th><th>FARM</th><th>FARMER</th><th>SIZE (HA)</th><th>PARCELS</th><th></th></tr></thead>
      <tbody>
        <?php if (!$farms): ?>
          <tr><td colspan="6" class="muted">No farms yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($farms as $i => $row): ?>
          <tr style="--i:<?= (int) $i ?>">
            <td><?= (int) $row['id_exp'] ?></td>
            <td><b><?= $esc($row['adresse']) ?></b></td>
            <td><?= $esc($row['username']) ?><small><?= $esc($row['email']) ?></small></td>
            <td class="num"><?= (int) $row['taille_exp'] ?></td>
            <td class="num"><?= (int) $row['nombre_parc'] ?></td>
            <td>
              <?php if ($canWrite): ?>
                <div class="btns">
                  <a class="btn btn-outline btn-sm" href="index.php?action=admin_exploitation_edit&amp;id=<?= (int) $row['id_exp'] ?>">Edit</a>
                  <?php $kind = 'farm'; $rowId = (int) $row['id_exp']; $name = $row['adresse']; require __DIR__ . '/_delete.php'; ?>
                </div>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
