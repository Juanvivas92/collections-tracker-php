<?php
require_once __DIR__ . '/includes/auth.php';
requireColLogin();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$settings = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1")->fetch();
$rate = (float)($settings['exchange_rate'] ?? 50.00);
$secCurrency = $settings['secondary_currency'] ?? 'VES';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_rate'])) {
    $newRate = (float)($_POST['exchange_rate'] ?? 0);
    $newCurr = strtoupper(trim($_POST['secondary_currency'] ?? 'VES'));
    $newCurr = preg_replace('/[^A-Z]/', '', substr($newCurr, 0, 6)) ?: 'VES';

    if ($newRate > 0) {
        $stmt = $pdo->prepare("UPDATE settings SET exchange_rate = ?, secondary_currency = ? WHERE id = 1");
        $stmt->execute([$newRate, $newCurr]);
        redirect('index.php', 'Tasa de referencia actualizada correctamente.');
    } else {
        redirect('index.php', 'Ingresa una tasa mayor que cero.', 'warning');
    }
}

$stageFilter = $_GET['stage'] ?? '';
$search = trim($_GET['q'] ?? '');
$allowedStages = ['Al día', 'Recordatorio Enviado', 'Promesa de Pago', 'En Mora', 'Pagada'];

$where = [];
$params = [];

if (in_array($stageFilter, $allowedStages, true)) {
    $where[] = "collection_stage = ?";
    $params[] = $stageFilter;
}
if ($search !== '') {
    $where[] = "(invoice_number LIKE ? OR client_name LIKE ? OR contact_person LIKE ?)";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql = "SELECT * FROM invoices";
if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY due_date ASC, id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$invoices = $stmt->fetchAll();

$totalReceivableUsd = (float)$pdo->query("SELECT COALESCE(SUM(GREATEST(total_usd - paid_usd, 0)), 0) FROM invoices WHERE collection_stage != 'Pagada'")->fetchColumn();
$totalOverdueUsd = (float)$pdo->query("SELECT COALESCE(SUM(GREATEST(total_usd - paid_usd, 0)), 0) FROM invoices WHERE collection_stage != 'Pagada' AND due_date < CURDATE()")->fetchColumn();
$totalCollectedUsd = (float)$pdo->query("SELECT COALESCE(SUM(paid_usd), 0) FROM invoices")->fetchColumn();

$pageTitle = 'Cartera por Cobrar';
require_once __DIR__ . '/includes/header.php';
?>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <form method="POST" class="row g-2 align-items-end">
      <input type="hidden" name="update_rate" value="1">
      <div class="col-md-4">
        <label class="form-label small text-muted mb-1">Tasa de referencia (1 USD =)</label>
        <input type="number" step="0.0001" min="0.0001" name="exchange_rate" value="<?= e((string)$rate) ?>" class="form-control" required>
      </div>
      <div class="col-md-3">
        <label class="form-label small text-muted mb-1">Moneda secundaria</label>
        <input type="text" name="secondary_currency" value="<?= e($secCurrency) ?>" class="form-control" maxlength="6" required>
      </div>
      <div class="col-md-5 d-flex justify-content-md-end align-items-center gap-2">
        <button type="submit" class="btn btn-dark">Actualizar Tasa</button>
      </div>
    </form>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <div class="text-muted small">Cartera Pendiente por Cobrar</div>
        <div class="fs-4 fw-bold text-primary"><?= formatUsd($totalReceivableUsd) ?></div>
        <div class="small text-muted"><?= formatSecondary($totalReceivableUsd, $rate, $secCurrency) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <div class="text-muted small">Saldo Vencido (Atrasado)</div>
        <div class="fs-4 fw-bold text-danger"><?= formatUsd($totalOverdueUsd) ?></div>
        <div class="small text-muted"><?= formatSecondary($totalOverdueUsd, $rate, $secCurrency) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <div class="text-muted small">Total Recuperado / Cobrado</div>
        <div class="fs-4 fw-bold text-success"><?= formatUsd($totalCollectedUsd) ?></div>
        <div class="small text-muted"><?= formatSecondary($totalCollectedUsd, $rate, $secCurrency) ?></div>
      </div>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <form method="GET" class="row g-2 align-items-center">
      <div class="col-md-6">
        <input type="text" name="q" value="<?= e($search) ?>" class="form-control" placeholder="Buscar por factura (FAC-...), cliente o contacto...">
      </div>
      <div class="col-md-4">
        <select name="stage" class="form-select">
          <option value="">Todas las etapas</option>
          <?php foreach ($allowedStages as $st): ?>
            <option value="<?= $st ?>" <?= $stageFilter === $st ? 'selected' : '' ?>><?= $st ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 d-flex gap-1">
        <button type="submit" class="btn btn-dark w-100">Filtrar</button>
        <a href="index.php" class="btn btn-outline-secondary">X</a>
      </div>
    </form>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Factura</th>
          <th>Cliente / Contacto</th>
          <th>Vencimiento</th>
          <th>Etapa</th>
          <th>Saldo Pendiente</th>
          <th class="text-end">Gestión</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$invoices): ?>
          <tr><td colspan="6" class="text-center py-4 text-muted">No hay facturas que coincidan con el filtro.</td></tr>
        <?php endif; ?>
        <?php foreach ($invoices as $inv):
          $balance = max(0, (float)$inv['total_usd'] - (float)$inv['paid_usd']);
          $overdueDays = daysOverdue($inv['due_date'], $inv['collection_stage']);
        ?>
          <tr>
            <td class="fw-bold"><?= e($inv['invoice_number']) ?></td>
            <td>
              <div class="fw-semibold"><?= e($inv['client_name']) ?></div>
              <div class="small text-muted"><?= e($inv['contact_person']) ?><?php if ($inv['contact_phone']): ?> · <?= e($inv['contact_phone']) ?><?php endif; ?></div>
            </td>
            <td>
              <div><?= e($inv['due_date']) ?></div>
              <?php if ($overdueDays > 0): ?>
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><?= $overdueDays ?> días vencida</span>
              <?php elseif ($inv['collection_stage'] === 'Promesa de Pago' && $inv['promise_date']): ?>
                <span class="small text-warning-emphasis fw-semibold">Promesa: <?= e($inv['promise_date']) ?></span>
              <?php endif; ?>
            </td>
            <td><span class="badge <?= stageBadge($inv['collection_stage']) ?>"><?= e($inv['collection_stage']) ?></span></td>
            <td>
              <div class="fw-bold <?= $balance > 0 ? 'text-danger' : 'text-success' ?>"><?= formatUsd($balance) ?></div>
              <div class="small text-muted"><?= formatSecondary($balance, $rate, $secCurrency) ?></div>
            </td>
            <td class="text-end">
              <a href="invoice_view.php?id=<?= (int)$inv['id'] ?>" class="btn btn-sm btn-outline-primary">Gestionar</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>