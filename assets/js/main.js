// Shared helpers used across module pages. Relies on BASE_URL / CSRF_TOKEN / I18N
// globals defined inline in includes/footer.php.

function postJSON(url, params) {
  const body = new URLSearchParams({ ...params, csrf_token: CSRF_TOKEN });
  return fetch(BASE_URL + url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: body.toString(),
  }).then((r) => r.json());
}

function notifyError(message) {
  Swal.fire(I18N.errorTitle, message || I18N.genericError, 'error');
}

// Generic delete-with-confirmation.
// <button data-delete-url="/api/delete_bike.php" data-delete-id="5" data-delete-label="STK-0001">Delete</button>
document.addEventListener('click', function (e) {
  const btn = e.target.closest('[data-delete-url]');
  if (!btn) return;
  e.preventDefault();

  const url = btn.getAttribute('data-delete-url');
  const id = btn.getAttribute('data-delete-id');
  const label = btn.getAttribute('data-delete-label') || '';

  Swal.fire({
    title: I18N.confirmDeleteTitle,
    text: label ? `${label} — ${I18N.confirmDeleteText}` : I18N.confirmDeleteText,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: I18N.deleteBtn,
    cancelButtonText: I18N.cancelBtn,
    confirmButtonColor: '#B23A32',
  }).then((result) => {
    if (!result.isConfirmed) return;
    postJSON(url, { id })
      .then((data) => {
        if (data.success) {
          Swal.fire(I18N.deletedTitle, data.message || '', 'success').then(() => window.location.reload());
        } else {
          notifyError(data.message);
        }
      })
      .catch(() => notifyError(I18N.connectError));
  });
});
