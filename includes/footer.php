  </main>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
  const BASE_URL = "<?= BASE_URL ?>";
  const CSRF_TOKEN = "<?= csrf_token() ?>";
  const I18N = <?= json_encode([
      'confirmDeleteTitle' => t('Are you sure?'),
      'confirmDeleteText' => t('This will be deleted permanently — it cannot be undone.'),
      'deleteBtn' => t('Delete'),
      'cancelBtn' => t('Cancel'),
      'deletedTitle' => t('Deleted'),
      'errorTitle' => t('Error'),
      'genericError' => t('Something went wrong, please try again.'),
      'connectError' => t('Could not connect to the server.'),
      'waitTitle' => t('Wait'),
      'needOneBikeText' => t('At least one bike is required.'),
      'markPaidTitle' => t('Record Installment Payment'),
      'amountReceivedLabel' => t('Amount Received (Rs.)'),
      'confirmBtn' => t('Confirm'),
      'validAmountText' => t('Enter a valid amount'),
      'paymentRecordedTitle' => t('Payment Recorded'),
      'present' => t('Present'),
      'absent' => t('Absent'),
      'leave' => t('Leave'),
      'halfDay' => t('Half Day'),
      'saveBtn' => t('Save'),
  ], JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<?php if (!empty($extraScripts)) foreach ($extraScripts as $src): ?>
<script src="<?= BASE_URL . $src ?>"></script>
<?php endforeach; ?>
</body>
</html>
