(function () {
  'use strict';
  var lines = document.getElementById('as-lines');
  var add = document.getElementById('as-add-line');
  var next = lines ? lines.children.length : 0;
  if (add) add.addEventListener('click', function () {
    if (lines.children.length >= 100) return;
    var row = lines.children[0].cloneNode(true);
    row.querySelectorAll('[name]').forEach(function (input) {
      input.name = input.name.replace(/lines\[\d+\]/, 'lines[' + next + ']');
      input.value = '';
    });
    next += 1;
    lines.appendChild(row);
  });
  if (lines) lines.addEventListener('click', function (event) {
    var remove = event.target.closest('.as-remove');
    if (remove && lines.children.length > 1) remove.closest('tr').remove();
  });
  document.querySelectorAll('.as-print').forEach(function (button) {
    button.addEventListener('click', function () { window.print(); });
  });
  document.querySelectorAll('.as-confirm').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
  });
  var counts = document.getElementById('as-counts');
  if (counts) {
    counts.addEventListener('input', function (event) {
      if (!event.target.classList.contains('as-count')) return;
      var row = event.target.closest('tr');
      row.querySelector('.as-difference').textContent = event.target.value === '' ? '—' : (Number(event.target.value) - Number(row.dataset.quantity)).toFixed(4);
    });
    document.getElementById('as-item-search').addEventListener('input', function (event) {
      var search = event.target.value.toLocaleLowerCase();
      counts.querySelectorAll('tr').forEach(function (row) { row.hidden = !row.textContent.toLocaleLowerCase().includes(search); });
    });
    document.getElementById('as-inventory-form').addEventListener('submit', function (event) {
      var selected = Array.from(counts.querySelectorAll('.as-count')).filter(function (input) { return input.value !== ''; });
      if (selected.length < 1 || selected.length > 100) {
        event.preventDefault();
        window.alert(this.dataset.lineLimit);
        return;
      }
      // Keep POST below PHP max_input_vars even for a large article catalogue.
      counts.querySelectorAll('tr').forEach(function (row) {
        var empty = row.querySelector('.as-count').value === '';
        row.querySelectorAll('input').forEach(function (input) { input.disabled = empty; });
      });
    });
  }
}());
