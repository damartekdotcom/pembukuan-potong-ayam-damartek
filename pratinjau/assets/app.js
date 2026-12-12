// Konfirmasi sebelum hapus
document.querySelectorAll('form[data-tanya]').forEach(function (f) {
  f.addEventListener('submit', function (ev) {
    if (!confirm(f.dataset.tanya)) ev.preventDefault();
  });
});

// Hitung total otomatis di form penjualan (berat x harga)
document.querySelectorAll('[data-hitung-total]').forEach(function (f) {
  var berat = f.querySelector('[name=berat_kg]'), harga = f.querySelector('[name=harga_per_kg]');
  var out = f.querySelector('[data-total]'), bayar = f.querySelector('[name=dibayar]');
  function ubah() {
    var t = Math.round((parseFloat(String(berat.value).replace(',', '.')) || 0) * (parseFloat(harga.value) || 0));
    out.textContent = 'Rp ' + t.toLocaleString('id-ID');
    if (bayar && bayar.dataset.ikut !== '0') bayar.value = t;
  }
  if (bayar) bayar.addEventListener('input', function () { bayar.dataset.ikut = '0'; });
  berat.addEventListener('input', ubah); harga.addEventListener('input', ubah);
});

// Pratinjau hitungan di form kulakan
document.querySelectorAll('[data-hitung-kulakan]').forEach(function (f) {
  var n = function (x) { var el = f.querySelector('[name=' + x + ']'); return el ? (parseFloat(String(el.value).replace(',', '.')) || 0) : 0; };
  var out = f.querySelector('[data-ringkas]');
  function ubah() {
    var beli = n('berat_beli_kg'), hasil = n('berat_hasil_kg') || beli;
    var modal = beli * n('harga_beli_per_kg') + n('biaya_potong') + n('biaya_transport') + n('biaya_lain');
    var hpp = hasil > 0 ? modal / hasil : 0;
    var rend = beli > 0 ? hasil / beli * 100 : 0;
    out.innerHTML = 'Modal <b>Rp ' + Math.round(modal).toLocaleString('id-ID') + '</b> · hasil ' + hasil.toLocaleString('id-ID') +
      ' kg (' + rend.toFixed(1).replace('.', ',') + '%) · HPP <b>Rp ' + Math.round(hpp).toLocaleString('id-ID') + '/kg</b>';
  }
  f.addEventListener('input', ubah); ubah();
});
