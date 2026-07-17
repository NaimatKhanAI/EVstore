document.addEventListener('DOMContentLoaded', function () {
  const rowsContainer = document.getElementById('bike-rows');
  const template = document.getElementById('bike-row-template');
  const addBtn = document.getElementById('add-row-btn');

  if (!rowsContainer || !template || !addBtn) return;

  addBtn.addEventListener('click', function () {
    const clone = template.content.cloneNode(true);
    rowsContainer.appendChild(clone);
  });

  rowsContainer.addEventListener('click', function (e) {
    const btn = e.target.closest('.remove-row');
    if (!btn) return;
    const rows = rowsContainer.querySelectorAll('.bike-row');
    if (rows.length <= 1) {
      Swal.fire(I18N.waitTitle, I18N.needOneBikeText, 'info');
      return;
    }
    btn.closest('.bike-row').remove();
  });
});
