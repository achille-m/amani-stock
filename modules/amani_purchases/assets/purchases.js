(function () {
  'use strict';
  var lines = document.getElementById('ap-lines');
  var add = document.getElementById('ap-add-line');
  var next = lines ? lines.children.length : 0;
  if (add) add.addEventListener('click', function () {
    if (!lines.children.length || lines.children.length >= 100) return;
    var row = lines.children[0].cloneNode(true);
    row.querySelectorAll('[name]').forEach(function (input) {
      input.name = input.name.replace(/lines\[\d+\]/, 'lines[' + next + ']');
      input.value = input.name.indexOf('[tax_rate]') !== -1 ? '0' : '';
    });
    next += 1; lines.appendChild(row);
  });
  if (lines) lines.addEventListener('click', function (event) {
    var button = event.target.closest('.ap-remove');
    if (button && lines.children.length > 1) button.closest('tr').remove();
  });
  document.querySelectorAll('.ap-print').forEach(function (button) { button.addEventListener('click', function () { window.print(); }); });
  document.querySelectorAll('.ap-confirm').forEach(function (form) {
    form.addEventListener('submit', function (event) { if (!window.confirm(form.dataset.confirm)) event.preventDefault(); });
  });
  var invoice = document.getElementById('ap-invoice-form');
  if (invoice) invoice.addEventListener('input', function () {
    var cents = function (n) { return Math.round((n + Number.EPSILON) * 100); };
    var total = 0;
    invoice.querySelectorAll('.ap-invoice-qty').forEach(function (input) {
      var qty = Number(input.value || 0), price = Number(input.dataset.price), rate = Number(input.dataset.tax), billed = Number(input.dataset.billed);
      var before = cents(billed * price), after = cents((billed + qty) * price);
      total += after - before + Math.round(after * rate / 100) - Math.round(before * rate / 100);
    });
    document.getElementById('ap-invoice-estimate').textContent = (total / 100).toFixed(2);
  });
}());
