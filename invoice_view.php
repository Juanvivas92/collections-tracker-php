<?php
require_once __DIR__ . '/includes/auth.php';
requireColLogin();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    redirect('index.php', 'Factura no encontrada.', 'warning');
}

$settings = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1")->fetch();
$rate = (float)($settings['exchange_rate'] ?? 50.00);
$secCurrency = $settings['secondary_currency'] ?? 'VES';

$allowedStages = ['Al día', 'Recordatorio Enviado', 'Promesa de Pago', 'En Mora', 'Pagada'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newStage = in_array($_POST['collection_stage'] ?? '', $allowedStages, true) ? $_POST['collection_stage'] : $invoice['collection_stage'];
    $actionType = trim($_POST['action_type'] ?? 'Seguimiento de cobranza');
    $newPayment = max(0, (float)($_POST['new_payment_usd'] ?? 0));
    $promiseDate = trim($_POST['promise_date'] ?? '');
    $logNote = trim($_POST['log_note'] ?? '');

    $updatedPaid = round((float)$invoice['paid_usd'] + $newPayment, 2);
    if ($updatedPaid >= (float)$invoice['total_usd']) {
        $updatedPaid = (float)$invoice['total_usd'];
        $newStage = 'Pagada';
    }

    if ($logNote === '') {
        $logNote = $newPayment > 0
            ? "Abono registrado por " . formatUsd($newPayment) . "."
            : "Actualización de etapa a {$newStage}.";
    }

    try {
        $pdo->beginTransaction();

        $upd = $pdo->prepare("UPDATE invoices SET paid_usd = ?, collection_stage = ?, promise_date = ? WHERE id = ?");
        $upd->execute([
            $updatedPaid,
            $newStage,
            $promiseDate !== '' ? $promiseDate : null,
            $id,
        ]);

        $insLog = $pdo->prepare("INSERT INTO collection_logs (invoice_id, action_type, amount_paid_usd, note) VALUES (?, ?, ?, ?)");
        $insLog->execute([$id, $actionType, round($newPayment, 2), $logNote]);

        $pdo->commit();
        redirect("invoice_view.php?id={$id}", 'Gestión de cobranza registrada.');
    } catch (Throwable $e) {
        $pdo->rollBack();
        redirect("invoice_view.php?id={$id}", 'Error al guardar la gestión.', 'danger');
    }
}

$logsStmt = $pdo->prepare("SELECT * FROM collection_logs WHERE invoice_id = ? ORDER BY id DESC");
$logsStmt->execute([$id]);
$logs = $logsStmt->fetchAll();

$balanceUsd = max(0, (float)$invoice['total_usd'] - (float)$invoice['paid_usd']);
$overdueDays = daysOverdue($invoice['due_date'], $invoice['collection_stage']);

$reminderMsg = "Hola {$invoice['contact_person']}, te saludamos respecto a la factura {$invoice['invoice_number']} de {$invoice['client_name']} con vencimiento {$invoice['due_date']}. Saldo pendiente: " . formatUsd($balanceUsd) . " (" . formatSecondary($balanceUsd, $rate, $secCurrency) . "). Quedamos atentos a tu confirmación de pago.";

$pageTitle = $invoice['invoice_number'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h4 class="fw-bold mb-0"><?= e($invoice['invoice_number']) ?> — <?= e($invoice['client_name']) ?></h4>
    <div class="small text-muted">
      Contacto: <?= e($invoice['contact_person']) ?>
      <?php if ($invoice['contact_phone']): ?> · <?= e($invoice['contact_phone']) ?><?php endif; ?>
      <?php if ($invoice['contact_email']): ?> · <?= e($invoice['contact_email']) ?><?php endif; ?>
    </div>
  </div>
  <a href="index.php" class="btn btn-outline-dark btn-sm">Volver a Cartera</a>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <span class="badge <?= stageBadge($invoice['collection_stage']) ?> fs-6"><?= e($invoice['collection_stage']) ?></span>
          <?php if ($overdueDays > 0): ?>
            <span class="badge bg-danger"><?= $overdueDays ?> días de atraso</span>
          <?php endif; ?>
        </div>

        <div class="row g-3 small mb-3">
          <div class="col-sm-4">
            <div class="text-muted">Fecha Emisión</div>
            <div class="fw-semibold"><?= e($invoice['issue_date']) ?></div>
          </div>
          <div class="col-sm-4">
            <div class="text-muted">Fecha Vencimiento</div>
            <div class="fw-semibold"><?= e($invoice['due_date']) ?></div>
          </div>
          <div class="col-sm-4">
            <div class="text-muted">Promesa de Pago</div>
            <div class="fw-semibold"><?= e($invoice['promise_date'] ?: 'Sin fecha') ?></div>
          </div>
        </div>

        <div class="border-top pt-3 small">
          <div class="d-flex justify-content-between mb-1">
            <span class="text-muted">Monto Original:</span>
            <span class="fw-semibold"><?= formatUsd((float)$invoice['total_usd']) ?></span>
          </div>
          <div class="d-flex justify-content-between text-success mb-1">
            <span>Total Abonado:</span>
            <span class="fw-semibold"><?= formatUsd((float)$invoice['paid_usd']) ?></span>
          </div>
          <div class="d-flex justify-content-between fs-6 fw-bold <?= $balanceUsd > 0 ? 'text-danger' : 'text-success' ?> mt-2">
            <span>Saldo Pendiente:</span>
            <span><?= formatUsd($balanceUsd) ?> <span class="text-muted fw-normal small">(<?= formatSecondary($balanceUsd, $rate, $secCurrency) ?>)</span></span>
          </div>
        </div>

        <?php if ($balanceUsd > 0): ?>
          <div class="mt-4 p-3 bg-light rounded border">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <strong class="small">Recordatorio rápido (WhatsApp / Correo)</strong>
              <button type="button" id="copyReminderBtn" class="btn btn-sm btn-outline-primary">Copiar mensaje</button>
            </div>
            <textarea id="reminderText" rows="3" class="form-control form-control-sm" readonly><?= e($reminderMsg) ?></textarea>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body p-4">
        <h6 class="fw-bold mb-3">Bitácora de Gestión y Pagos</h6>
        <?php if (!$logs): ?>
          <p class="text-muted small mb-0">Sin gestiones registradas aún.</p>
        <?php else: ?>
          <div class="list-group list-group-flush">
            <?php foreach ($logs as $lg): ?>
              <div class="list-group-item px-0">
                <div class="d-flex justify-content-between align-items-center">
                  <span class="fw-semibold small"><?= e($lg['action_type']) ?></span>
                  <span class="text-muted small"><?= e($lg['created_at']) ?></span>
                </div>
                <?php if ((float)$lg['amount_paid_usd'] > 0): ?>
                  <div class="small text-success fw-semibold">+ Abono: <?= formatUsd((float)$lg['amount_paid_usd']) ?></div>
                <?php endif; ?>
                <div class="small text-secondary mt-1"><?= nl2br(e($lg['note'])) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4">
        <h5 class="fw-bold mb-3">Registrar Gestión o Abono</h5>
        <form method="POST">
          <div class="mb-3">
            <label class="form-label">Tipo de acción</label>
            <select name="action_type" class="form-select">
              <option value="Recordatorio WhatsApp / Correo">Recordatorio WhatsApp / Correo</option>
              <option value="Llamada de seguimiento">Llamada de seguimiento</option>
              <option value="Acuerdo / Promesa de pago">Acuerdo / Promesa de pago</option>
              <option value="Abono / Pago recibido">Abono / Pago recibido</option>
              <option value="Escalamiento / Mora">Escalamiento / Mora</option>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label">Etapa de cobranza</label>
            <select name="collection_stage" class="form-select">
              <?php foreach ($allowedStages as $st): ?>
                <option value="<?= $st ?>" <?= $invoice['collection_stage'] === $st ? 'selected' : '' ?>><?= $st ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label">Registrar nuevo abono (USD)</label>
            <input type="number" step="0.01" min="0" max="<?= e((string)$balanceUsd) ?>" name="new_payment_usd" value="0.00" class="form-control">
            <div class="form-text">Deja en 0.00 si solo estás registrando seguimiento o promesa.</div>
          </div>

          <div class="mb-3">
            <label class="form-label">Fecha de promesa de pago (opcional)</label>
            <input type="date" name="promise_date" value="<?= e($invoice['promise_date'] ?? '') ?>" class="form-control">
          </div>

          <div class="mb-3">
            <label class="form-label">Detalle de la gestión</label>
            <textarea name="log_note" rows="3" class="form-control" placeholder="Ej. Se habló con cuentas por pagar, programan transferencia para el viernes..."></textarea>
          </div>

          <button type="submit" class="btn btn-primary w-100">Guardar Gestión</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
const copyBtn = document.getElementById('copyReminderBtn');
if (copyBtn) {
  copyBtn.addEventListener('click', () => {
    const txt = document.getElementById('reminderText');
    txt.select();
    navigator.clipboard.writeText(txt.value);
    copyBtn.textContent = '¡Copiado!';
    setTimeout(() => copyBtn.textContent = 'Copiar mensaje', 2000);
  });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>