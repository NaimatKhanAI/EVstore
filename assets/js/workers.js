document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.attendance-cell').forEach(function (cell) {
    cell.addEventListener('click', function () {
      const workerId = cell.getAttribute('data-worker-id');
      const date = cell.getAttribute('data-date');
      const current = cell.getAttribute('data-status');

      Swal.fire({
        title: date,
        input: 'select',
        inputOptions: {
          present: I18N.present,
          absent: I18N.absent,
          leave: I18N.leave,
          half_day: I18N.halfDay,
        },
        inputValue: current || 'present',
        showCancelButton: true,
        confirmButtonText: I18N.saveBtn,
        confirmButtonColor: '#C4501E',
        cancelButtonText: I18N.cancelBtn,
      }).then((result) => {
        if (!result.isConfirmed) return;
        postJSON('/api/mark_attendance.php', { worker_id: workerId, date, status: result.value })
          .then((data) => {
            if (data.success) {
              window.location.reload();
            } else {
              notifyError(data.message);
            }
          })
          .catch(() => notifyError(I18N.connectError));
      });
    });
  });
});
