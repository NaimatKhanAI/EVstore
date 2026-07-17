document.addEventListener('DOMContentLoaded', function () {
  const btn = document.getElementById('mark-paid-btn');
  if (!btn) return;

  btn.addEventListener('click', function () {
    const paymentId = btn.getAttribute('data-payment-id');
    const amountDue = btn.getAttribute('data-amount-due');

    Swal.fire({
      title: I18N.markPaidTitle,
      input: 'number',
      inputValue: amountDue,
      inputLabel: I18N.amountReceivedLabel,
      showCancelButton: true,
      confirmButtonText: I18N.confirmBtn,
      confirmButtonColor: '#C4501E',
      cancelButtonText: I18N.cancelBtn,
      inputValidator: (value) => {
        if (!value || Number(value) <= 0) return I18N.validAmountText;
      },
    }).then((result) => {
      if (!result.isConfirmed) return;
      postJSON('/api/mark_installment_paid.php', { payment_id: paymentId, amount_paid: result.value })
        .then((data) => {
          if (data.success) {
            Swal.fire(I18N.paymentRecordedTitle, data.message || '', 'success').then(() => window.location.reload());
          } else {
            notifyError(data.message);
          }
        })
        .catch(() => notifyError(I18N.connectError));
    });
  });
});
