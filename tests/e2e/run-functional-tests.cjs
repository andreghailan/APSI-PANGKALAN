const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const baseUrl = process.env.APP_URL || 'http://127.0.0.1:8000';
const evidenceDir = path.resolve(__dirname, '..', '..', 'docs', 'bukti');
const reportFile = path.resolve(__dirname, '..', '..', 'docs', 'hasil-pengujian.md');
const results = [];
const today = new Date().toISOString().slice(0, 10);
const tomorrow = new Date(Date.now() + 86400000).toISOString().slice(0, 10);

const cases = {
  'TC-01': ['Login dan akses (FR-11, NFR-02)', 'Login dengan akun pemilik dari seeder.', 'Masuk ke Beranda.'],
  'TC-02': ['Login dan akses (FR-11, NFR-02)', 'Login memakai kata sandi yang salah.', 'Tetap di halaman Masuk dan menampilkan pesan gagal.'],
  'TC-03': ['Login dan akses (FR-11, NFR-02)', 'Buka /beranda, /riwayat, /jatah, /stok tanpa login.', 'Semua rute diarahkan ke halaman Masuk.'],
  'TC-04': ['Catat penjualan (UC-01, FR-01, FR-02)', 'Beli biasa: Bu Siti, 2 tabung, harga standar, tanggal hari ini.', 'Tersimpan dengan pesan sukses dan stok berkurang 2.'],
  'TC-05': ['Catat penjualan (UC-01, FR-01, FR-02)', 'Nama kosong dan jumlah 0.', 'Ditolak dengan pesan error yang jelas.'],
  'TC-06': ['Catat penjualan (UC-01, FR-01, FR-02)', 'Jumlah melebihi stok tersedia.', 'Muncul peringatan stok tidak cukup, tidak tersimpan, stok tetap.'],
  'TC-07': ['Catat penjualan (UC-01, FR-01, FR-02)', 'Tanggal transaksi di masa depan.', 'Ditolak dengan pesan validasi.'],
  'TC-08': ['Ambil jatah (UC-01, UC-03, FR-04, FR-05)', 'Ambil satu tabung dari jatah aktif dengan konfirmasi pengambil.', 'Tersimpan; sisa/status jatah dan stok berubah.'],
  'TC-09': ['Ambil jatah (UC-01, UC-03, FR-04, FR-05)', 'Jumlah melebihi sisa jatah aktif.', 'Muncul peringatan dan transaksi tidak tersimpan.'],
  'TC-10': ['Ambil jatah (UC-01, UC-03, FR-04, FR-05)', 'Tidak mencentang konfirmasi pengambil.', 'Tombol simpan tidak aktif atau penyimpanan ditolak.'],
  'TC-11': ['Riwayat dan rekap (UC-02, FR-03, FR-07)', 'Cari pembeli Bu Siti yang baru disimpan.', 'Hanya transaksi yang cocok ditampilkan.'],
  'TC-12': ['Riwayat dan rekap (UC-02, FR-03, FR-07)', 'Cari kata yang tidak ada: zzzz.', 'Muncul pesan Tidak ada penjualan yang cocok.'],
  'TC-13': ['Riwayat dan rekap (UC-02, FR-03, FR-07)', 'Filter Dari lebih besar daripada Sampai.', 'Pesan error validasi tanggal ditampilkan.'],
  'TC-14': ['Riwayat dan rekap (UC-02, FR-03, FR-07)', 'Tampilkan rekap Per hari dan Per minggu untuk hari ini.', 'Kedua rekap tampil dan angka hariannya konsisten.'],
  'TC-15': ['Koreksi dan batal (FR-06)', 'Koreksi penjualan Bu Siti dari 2 menjadi 3 tabung.', 'Stok dan sisa jatah disesuaikan.'],
  'TC-16': ['Koreksi dan batal (FR-06)', 'Batalkan penjualan Bu Siti dengan alasan.', 'Status Dibatalkan; stok dan sisa jatah kembali.'],
  'TC-17': ['Kelola jatah (UC-03, FR-04, FR-09, FR-10)', 'Tambah jatah valid dengan pemesan dan pengambil berbeda.', 'Jatah muncul dengan status Belum diambil.'],
  'TC-18': ['Kelola jatah (UC-03, FR-04, FR-09, FR-10)', 'Tambah jatah dengan nama kosong dan jumlah 0.', 'Data ditolak dengan pesan validasi.'],
  'TC-19': ['Kelola jatah (UC-03, FR-04, FR-09, FR-10)', 'Cari jatah berdasarkan nomor HP pemesan dan status berjalan.', 'Hasil sesuai pencarian dan status.'],
  'TC-20': ['Kelola jatah (UC-03, FR-04, FR-09, FR-10)', 'Buka ringkasan jatah siap kirim WhatsApp.', 'Ringkasan menampilkan data jatah dengan benar.'],
  'TC-21': ['Kelola jatah (UC-03, FR-04, FR-09, FR-10)', 'Batalkan jatah baru lalu aktifkan kembali.', 'Status berubah menjadi Dibatalkan lalu aktif kembali.'],
  'TC-22': ['Stok dan jadwal (UC-04, FR-08, FR-12, FR-13)', 'Catat penerimaan 20 tabung.', 'Stok bertambah 20 dan mutasi tercatat.'],
  'TC-23': ['Stok dan jadwal (UC-04, FR-08, FR-12, FR-13)', 'Catat penerimaan 0 dan jumlah negatif.', 'Kedua nilai ditolak dengan validasi.'],
  'TC-24': ['Stok dan jadwal (UC-04, FR-08, FR-12, FR-13)', 'Sesuaikan stok fisik berbeda 3 tabung dengan alasan.', 'Stok mengikuti hitung fisik dan selisih tercatat.'],
  'TC-25': ['Stok dan jadwal (UC-04, FR-08, FR-12, FR-13)', 'Masukkan hasil hitung sama dengan stok tercatat.', 'Muncul pesan tidak perlu dibetulkan.'],
  'TC-26': ['Stok dan jadwal (UC-04, FR-08, FR-12, FR-13)', 'Sesuaikan stok tanpa alasan.', 'Ditolak dengan pesan validasi alasan.'],
  'TC-27': ['Stok dan jadwal (UC-04, FR-08, FR-12, FR-13)', 'Tambah jadwal, ubah status menjadi Tertunda, lalu hapus.', 'Jadwal muncul, berubah status, kemudian terhapus.'],
  'TC-28': ['Stok dan jadwal (UC-04, FR-08, FR-12, FR-13)', 'Tambah jadwal tanpa tanggal.', 'Jadwal ditolak dengan pesan validasi.'],
  'TC-29': ['Stok dan jadwal (UC-04, FR-08, FR-12, FR-13)', 'Atur stok ke 0 dan lihat Beranda.', 'Peringatan stok habis/menipis tampil.'],
  'TC-30': ['Halaman publik (UC-05, FR-14, FR-15, NFR-04)', 'Cari jatah dengan nomor HP pemesan terdaftar.', 'Data jatah/pengambil/sisa/status tampil tanpa nomor telepon, harga, atau catatan internal.'],
  'TC-31': ['Halaman publik (UC-05, FR-14, FR-15, NFR-04)', 'Cari nomor/nama yang tidak terdaftar.', 'Muncul pesan Belum ada jatah aktif.'],
  'TC-32': ['Halaman publik (UC-05, FR-14, FR-15, NFR-04)', 'Cari dengan nomor telepon yang hanya mirip sebagian.', 'Tidak ada hasil jatah.'],
  'TC-33': ['Halaman publik (UC-05, FR-14, FR-15, NFR-04)', 'Kirim pencarian terlalu pendek.', 'Pesan validasi ditampilkan.'],
  'TC-34': ['Halaman publik (UC-05, FR-14, FR-15, NFR-04)', 'Lihat status stok umum dan jadwal terdekat.', 'Status tampil tanpa angka stok pasti, jadwal terdekat tampil.'],
  'TC-35': ['Halaman publik (UC-05, FR-14, FR-15, NFR-04)', 'Kirim pencarian lebih dari 12 kali dalam satu menit.', 'Percobaan dibatasi (HTTP 429 atau pesan pembatasan).'],
  'TC-36': ['Lainnya (NFR-03)', 'Ganti kata sandi: sandi lama salah, lalu data benar.', 'Sandi salah ditolak; sandi benar berhasil diganti.'],
  'TC-37': ['Lainnya (NFR-03)', 'Muat ulang halaman detail jatah yang baru dibuat.', 'Data tetap tampil setelah dimuat ulang.'],
  'TC-38': ['Lainnya (NFR-01)', 'Periksa Beranda, Catat Penjualan, Riwayat, Jatah, Stok pada lebar 390 px.', 'Tidak ada scroll horizontal pada semua halaman.'],
};

let page;
let ownerContext;
let publicContext;
let guestContext;
let badLoginContext;
let testJatahUrl;
let selectedJatahId;
let selectedJatahRemaining;

const bodyText = async (target = page) => (await target.locator('body').innerText()).replace(/\s+/g, ' ').trim();
const clickSaveSale = async () => {
  await page.getByRole('button', { name: 'Periksa dan Simpan' }).click();
  await page.getByRole('dialog').getByRole('button', { name: 'Ya, simpan' }).click();
  await page.waitForLoadState('domcontentloaded');
};
const openJatahSale = async () => {
  await page.goto(`${baseUrl}/transaksi/baru`);
  await page.getByRole('radio', { name: 'Ambil jatah' }).click();
  const options = await page.locator('#jatah_id option').evaluateAll((items) =>
    items.filter((item) => item.value).map((item) => ({ value: item.value, text: item.textContent.trim() })),
  );
  if (!options.length) throw new Error('Daftar jatah aktif kosong.');
  selectedJatahId = options[0].value;
  selectedJatahRemaining = Number((options[0].text.match(/sisa (\d+) tabung/) || [])[1] || 0);
  await page.locator('#jatah_id').selectOption(options[0].value);
  return options[0].text;
};
const stockNumber = async (target = page) => {
  const text = await bodyText(target);
  const match = text.match(/Stok tabung isi Stok (?:aman|menipis|habis) (\d+) tabung/)
    || text.match(/Stok tersedia (\d+) tabung/);
  if (!match) throw new Error(`Angka stok tidak ditemukan pada halaman: ${text.slice(0, 180)}`);
  return Number(match[1]);
};
const saveScreenshot = async (id) => {
  if (!page) return;
  await page.screenshot({ path: path.join(evidenceDir, `${id}.png`), fullPage: true, animations: 'disabled' });
};

async function runCase(id, actualFn) {
  let actual = '';
  let pass = false;
  let note = '';
  try {
    const outcome = await actualFn();
    actual = outcome.actual;
    pass = Boolean(outcome.pass);
    note = outcome.note || '';
  } catch (error) {
    actual = `Skenario gagal dijalankan: ${error.message}`;
  }
  try {
    await saveScreenshot(id);
  } catch (error) {
    actual += ` | Screenshot gagal: ${error.message}`;
    pass = false;
  }
  const [feature, scenario, expected] = cases[id];
  results.push({ id, feature, scenario, expected, actual, status: pass ? 'Lulus' : 'Gagal', note });
  console.log(`${id} ${pass ? 'LULUS' : 'GAGAL'}: ${actual}`);
}

function writeReport() {
  const tested = results.length;
  const passed = results.filter((item) => item.status === 'Lulus').length;
  const failed = tested - passed;
  const percentage = tested ? ((passed / tested) * 100).toFixed(2) : '0.00';
  const rows = results.map((item) =>
    `| ${item.id} | ${item.feature} | ${item.scenario} | ${item.expected} | ${item.actual.replace(/\s+/g, ' ').replace(/\|/g, '\\|')} | ${item.status} | [${item.id}.png](bukti/${item.id}.png) |`,
  );
  const findings = results.filter((item) => item.status === 'Gagal');
  const findingRows = findings.length
    ? findings.map((item, index) => `| ${index + 1} | ${item.id} | ${item.actual.replace(/\s+/g, ' ').replace(/\|/g, '\\|')} | Belum dilakukan; menunggu persetujuan pemilik. | Belum diuji ulang. |`)
    : ['| - | - | Tidak ada temuan yang gagal. | - | - |'];
  const report = [
    '# Hasil Pengujian Fungsional — Pangkalan Abdul Rahim',
    '',
    'Pengujian black-box dijalankan melalui UI aplikasi Laravel lokal menggunakan Playwright Chromium pada viewport 390 px untuk alur pemilik dan publik. Database lokal disiapkan dengan `php artisan migrate:fresh --seed`. Tidak ada kode aplikasi yang diubah.',
    '',
    '## 1.1 Tabel Pengujian Fungsional',
    '',
    '| ID | Fitur / FR-UC | Skenario dan data uji | Hasil yang diharapkan | Hasil aktual | Status | Bukti |',
    '|---|---|---|---|---|---|---|',
    ...rows,
    '',
    '## 1.2 Rekap',
    '',
    '| Jumlah test case | Diuji | Lulus | Gagal | Belum diuji | Persentase kelulusan |',
    '|---:|---:|---:|---:|---:|---|',
    `| 38 | ${tested} | ${passed} | ${failed} | ${38 - tested} | (${passed} / ${tested || 1}) x 100% = ${percentage}% |`,
    '',
    '## 1.3 Temuan dan Perbaikan',
    '',
    '| No | ID pengujian | Masalah yang ditemukan | Perbaikan yang dilakukan | Hasil uji ulang |',
    '|---:|---|---|---|---|',
    ...findingRows,
    '',
    'Tidak ada perbaikan aplikasi yang dilakukan. Temuan ditulis apa adanya dan menunggu persetujuan sebelum perubahan kode.',
    '',
  ].join('\n');
  fs.writeFileSync(reportFile, report, 'utf8');
}

async function main() {
  fs.mkdirSync(evidenceDir, { recursive: true });
  const browser = await chromium.launch({ headless: true });
  ownerContext = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, deviceScaleFactor: 1 });
  page = await ownerContext.newPage();
  page.setDefaultTimeout(15000);

  await runCase('TC-01', async () => {
    await page.goto(`${baseUrl}/masuk`);
    await page.locator('#email').fill('abdulrahim@pangkalan.test');
    await page.locator('#password').fill('pangkalan123');
    await page.getByRole('button', { name: 'Masuk' }).click();
    await page.waitForURL('**/beranda');
    const actual = await bodyText();
    return { actual: actual.match(/Halo, Abdul Rahim/)?.[0] || `URL ${page.url()}`, pass: page.url().endsWith('/beranda') && actual.includes('Halo, Abdul Rahim') };
  });

  await runCase('TC-02', async () => {
    badLoginContext = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true });
    const loginPage = await badLoginContext.newPage();
    page = loginPage;
    await loginPage.goto(`${baseUrl}/masuk`);
    await loginPage.locator('#email').fill('abdulrahim@pangkalan.test');
    await loginPage.locator('#password').fill('salah123');
    await loginPage.getByRole('button', { name: 'Masuk' }).click();
    await loginPage.waitForLoadState('domcontentloaded');
    const actual = await bodyText(loginPage);
    const onLogin = new URL(loginPage.url()).pathname === '/masuk';
    const alert = await loginPage.locator('[role="alert"]').allInnerTexts();
    return { actual: `URL /masuk=${onLogin}; pesan: ${alert.join(' ').trim() || 'tidak ada pesan error'}`, pass: onLogin && alert.length > 0 };
  });
  await badLoginContext.close();
  page = await ownerContext.newPage();
  page.setDefaultTimeout(15000);

  await runCase('TC-03', async () => {
    guestContext = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true });
    const guestPage = await guestContext.newPage();
    const paths = ['/beranda', '/riwayat', '/jatah', '/stok'];
    const resultsByPath = [];
    for (const route of paths) {
      await guestPage.goto(`${baseUrl}${route}`);
      resultsByPath.push(`${route} -> ${new URL(guestPage.url()).pathname}`);
    }
    const pass = resultsByPath.every((entry) => entry.endsWith('-> /masuk'));
    await guestPage.goto(`${baseUrl}/masuk`);
    page = guestPage;
    return { actual: resultsByPath.join('; '), pass };
  });
  await guestContext.close();
  {
    page = await ownerContext.newPage();
    page.setDefaultTimeout(15000);
  }

  await runCase('TC-04', async () => {
    await page.goto(`${baseUrl}/transaksi/baru`);
    const before = await stockNumber();
    await page.locator('#nama_pembeli').fill('Bu Siti');
    await page.locator('#jumlah_tabung').fill('2');
    await page.locator('#tanggal').fill(today);
    await clickSaveSale();
    const actual = await bodyText();
    const after = await stockNumber();
    const success = actual.match(/Tersimpan\. Stok sekarang \d+ tabung\./)?.[0] || 'pesan sukses tidak ditemukan';
    return { actual: `${success}; stok ${before} -> ${after}`, pass: actual.includes('Tersimpan.') && after === before - 2 };
  });

  await runCase('TC-05', async () => {
    await page.goto(`${baseUrl}/transaksi/baru`);
    await page.locator('#nama_pembeli').fill('');
    await page.locator('#jumlah_tabung').fill('0');
    const button = page.getByRole('button', { name: 'Periksa dan Simpan' });
    const disabled = await button.isDisabled();
    const alerts = await page.locator('[role="alert"]').allInnerTexts();
    return { actual: `Tombol simpan ${disabled ? 'nonaktif' : 'aktif'}; pesan: ${alerts.join(' ').trim() || 'tidak ada pesan error yang terlihat'}`, pass: alerts.some((text) => text.trim().length > 0) };
  });

  await runCase('TC-06', async () => {
    await page.goto(`${baseUrl}/transaksi/baru`);
    const stock = await stockNumber();
    await page.locator('#nama_pembeli').fill('Uji Stok Berlebih');
    await page.locator('#jumlah_tabung').fill(String(stock + 1));
    const warning = (await page.locator('.galat').allInnerTexts()).find((text) => text.includes('Stok tinggal')) || '';
    return { actual: warning || 'peringatan stok tidak terlihat', pass: warning.includes(`Stok tinggal ${stock} tabung`) && await page.getByRole('button', { name: 'Periksa dan Simpan' }).isDisabled() };
  });

  await runCase('TC-07', async () => {
    await page.goto(`${baseUrl}/transaksi/baru`);
    await page.locator('#nama_pembeli').fill('Uji Tanggal Depan');
    await page.locator('#jumlah_tabung').fill('1');
    await page.locator('#tanggal').fill(tomorrow);
    await page.getByRole('button', { name: 'Periksa dan Simpan' }).click();
    await page.getByRole('dialog').getByRole('button', { name: 'Ya, simpan' }).click();
    await page.waitForLoadState('domcontentloaded');
    const alert = (await page.locator('[role="alert"]').allInnerTexts()).join(' ').trim();
    return { actual: `URL ${new URL(page.url()).pathname}; pesan: ${alert || 'tidak ada pesan validasi'}`, pass: new URL(page.url()).pathname === '/transaksi/baru' && alert.length > 0 };
  });

  await runCase('TC-08', async () => {
    const option = await openJatahSale();
    const beforeStock = await stockNumber();
    await page.locator('#jumlah_tabung').fill('1');
    await page.locator('input[name="konfirmasi_pengambil"]').check();
    await clickSaveSale();
    const savedText = await bodyText();
    const afterStock = await stockNumber();
    await page.goto(`${baseUrl}/jatah/${selectedJatahId}`);
    const actual = await bodyText();
    const message = savedText.match(/Tersimpan\. Stok sekarang \d+ tabung\./)?.[0] || 'pesan sukses tidak ditemukan';
    const status = actual.match(/Baru diambil sebagian|Sudah diambil/)?.[0] || 'status tidak terbaca';
    const remaining = actual.match(/Masih \d+ tabung lagi/)?.[0] || 'sisa tidak terbaca';
    return { actual: `${option}; ${message}; ${remaining}; ${status}; stok ${beforeStock} -> ${afterStock}`, pass: savedText.includes('Tersimpan.') && afterStock === beforeStock - 1 && actual.includes(`Masih ${selectedJatahRemaining - 1} tabung lagi`) && (status === 'Baru diambil sebagian' || status === 'Sudah diambil') };
  });

  await runCase('TC-09', async () => {
    const option = await openJatahSale();
    const remaining = Number((option.match(/sisa (\d+) tabung/) || [])[1] || 1);
    await page.locator('#jumlah_tabung').fill(String(remaining + 1));
    const warning = (await page.locator('.galat').allInnerTexts()).find((text) => text.includes('Jatah masih')) || '';
    return { actual: `${option}; ${warning || 'peringatan sisa jatah tidak terlihat'}`, pass: warning.includes('Jatah masih') && await page.getByRole('button', { name: 'Periksa dan Simpan' }).isDisabled() };
  });

  await runCase('TC-10', async () => {
    const option = await openJatahSale();
    const disabled = await page.getByRole('button', { name: 'Periksa dan Simpan' }).isDisabled();
    const hint = (await page.locator('body').innerText()).match(/Centang konfirmasi pengambil dulu[^.\n]*/)?.[0] || '';
    return { actual: `${option}; tombol simpan ${disabled ? 'nonaktif' : 'aktif'}${hint ? `; ${hint}` : ''}`, pass: disabled };
  });

  await runCase('TC-11', async () => {
    await page.goto(`${baseUrl}/riwayat`);
    await page.locator('#q').fill('Bu Siti');
    await page.getByRole('button', { name: 'Cari' }).click();
    const actual = await bodyText();
    const names = await page.locator('section[aria-labelledby="h-daftar"] a.kartu').allInnerTexts();
    const pass = names.length > 0 && names.every((text) => text.toLowerCase().includes('bu siti'));
    return { actual: `Hasil ${names.length}: ${names.map((text) => text.replace(/\s+/g, ' ').trim()).join(' | ') || 'kosong'}`, pass };
  });

  await runCase('TC-12', async () => {
    await page.goto(`${baseUrl}/riwayat?q=zzzz`);
    const actual = await bodyText();
    const message = actual.match(/Tidak ada penjualan yang cocok\./)?.[0] || 'pesan tidak ditemukan';
    return { actual: message, pass: actual.includes('Tidak ada penjualan yang cocok.') };
  });

  await runCase('TC-13', async () => {
    await page.goto(`${baseUrl}/riwayat`);
    await page.getByRole('button', { name: 'Pilih tanggal' }).click();
    await page.locator('#dari').fill(tomorrow);
    await page.locator('#sampai').fill(today);
    await page.getByRole('button', { name: 'Tampilkan' }).click();
    const error = (await page.locator('.galat').allInnerTexts()).join(' ').trim();
    return { actual: error || 'pesan validasi tanggal tidak terlihat', pass: error.length > 0 };
  });

  await runCase('TC-14', async () => {
    await page.goto(`${baseUrl}/riwayat?dari=${today}&sampai=${today}`);
    await page.getByRole('tab', { name: 'Per hari' }).click();
    const daily = (await page.locator('[x-show="tab === \'harian\'"]').innerText()).replace(/\s+/g, ' ').trim();
    await page.getByRole('tab', { name: 'Per minggu' }).click();
    const weekly = (await page.locator('[x-show="tab === \'mingguan\'"]').innerText()).replace(/\s+/g, ' ').trim();
    const summary = await page.locator('section[aria-labelledby="h-rekap"]').innerText();
    const dailyNumbers = daily.match(/(\d+) tabung · ([^\n]+)/);
    const summaryNumbers = summary.match(/(\d+)\s+tabung\s+(\d+)\s+transaksi\s+([^\n]+)\s+uang masuk/);
    const pass = Boolean(dailyNumbers && summaryNumbers && dailyNumbers[1] === summaryNumbers[1] && dailyNumbers[2].trim() === summaryNumbers[3].trim() && weekly.length > 0);
    return { actual: `Per hari: ${daily}; Per minggu: ${weekly}; ringkasan: ${summaryNumbers ? summaryNumbers.join(' / ') : 'angka tidak terbaca'}`, pass };
  });

  await runCase('TC-15', async () => {
    await page.goto(`${baseUrl}/riwayat?q=Bu%20Siti`);
    await page.locator('section[aria-labelledby="h-daftar"] a').first().click();
    await page.getByRole('link', { name: 'Perbaiki' }).click();
    await page.locator('#jumlah_tabung').fill('3');
    await clickSaveSale();
    const actual = await bodyText();
    const qty = await page.locator('section[aria-label="Rincian transaksi"]').innerText();
    return { actual: `${actual.match(/Penjualan sudah diperbaiki[^.]*\./)?.[0] || 'pesan koreksi tidak ditemukan'}; ${qty.replace(/\s+/g, ' ').trim().slice(0, 100)}`, pass: actual.includes('Penjualan sudah diperbaiki') && qty.includes('3 tabung') };
  });

  await runCase('TC-16', async () => {
    const beforePage = await ownerContext.newPage();
    await beforePage.goto(`${baseUrl}/stok`);
    const before = await stockNumber(beforePage);
    await beforePage.close();
    await page.getByRole('button', { name: 'Batalkan' }).click();
    await page.locator('#alasan').fill('Pembeli tidak jadi membeli');
    await page.getByRole('button', { name: 'Ya, batalkan' }).click();
    await page.waitForLoadState('domcontentloaded');
    const actual = await bodyText();
    const afterPage = await ownerContext.newPage();
    await afterPage.goto(`${baseUrl}/stok`);
    const after = await stockNumber(afterPage);
    await afterPage.close();
    return { actual: `${actual.includes('Dibatalkan') ? 'Status Dibatalkan' : 'status Dibatalkan tidak terlihat'}; alasan ${actual.includes('Pembeli tidak jadi membeli') ? 'tersimpan' : 'tidak terlihat'}; stok ${before} -> ${after}`, pass: actual.includes('Dibatalkan') && actual.includes('Pembeli tidak jadi membeli') && after === before + 3 };
  });

  await runCase('TC-17', async () => {
    await page.goto(`${baseUrl}/jatah/baru`);
    await page.locator('#nama_pemesan').fill('Uji Jatah QA');
    await page.locator('#nama_pengambil').fill('Pengambil QA');
    await page.locator('#jumlah_jatah').fill('4');
    await page.locator('#tanggal').fill(today);
    await page.locator('#telepon_pemesan').fill('089900000001');
    await page.locator('#telepon_pengambil').fill('089900000002');
    await page.getByRole('button', { name: 'Simpan jatah' }).click();
    await page.waitForLoadState('domcontentloaded');
    testJatahUrl = page.url();
    const actual = await bodyText();
    return { actual: `${actual.includes('Uji Jatah QA') ? 'Uji Jatah QA tampil' : 'nama tidak terlihat'}; ${actual.match(/Belum diambil|Baru diambil sebagian|Sudah diambil/)?.[0] || 'status tidak terbaca'}; ${actual.match(/Jatah .* tersimpan\./)?.[0] || ''}`, pass: actual.includes('Uji Jatah QA') && actual.includes('Belum diambil') };
  });

  await runCase('TC-18', async () => {
    await page.goto(`${baseUrl}/jatah/baru`);
    await page.locator('#nama_pemesan').fill('');
    await page.locator('#nama_pengambil').fill('');
    await page.locator('#jumlah_jatah').fill('0');
    await page.locator('#tanggal').fill(today);
    await page.getByRole('button', { name: 'Simpan jatah' }).click();
    await page.waitForLoadState('domcontentloaded');
    const errors = (await page.locator('[role="alert"]').allInnerTexts()).join(' ').trim();
    return { actual: errors || 'tidak ada pesan validasi yang terlihat', pass: errors.length > 0 };
  });

  await runCase('TC-19', async () => {
    await page.goto(`${baseUrl}/jatah`);
    await page.locator('#q').fill('0813-9988-1245');
    await page.getByRole('button', { name: 'Cari' }).click();
    await page.getByRole('link', { name: 'Belum selesai' }).click();
    const actual = await bodyText();
    const names = await page.locator('a.kartu').allInnerTexts();
    const resultNames = names.filter((text) => text.includes('Pak Tono'));
    return { actual: `Kriteria nomor 0813-9988-1245 + Belum selesai; hasil Pak Tono: ${resultNames.length ? resultNames.join(' | ').replace(/\s+/g, ' ').trim() : 'tidak ditemukan'}`, pass: resultNames.length > 0 };
  });

  await runCase('TC-20', async () => {
    await page.goto(testJatahUrl);
    await page.getByRole('tab', { name: /Kirim WA/ }).click();
    const summary = await page.locator('pre').innerText();
    return { actual: summary.replace(/\s+/g, ' ').trim(), pass: summary.includes('Uji Jatah QA') && summary.includes('Pengambil QA') && summary.includes('4') };
  });

  await runCase('TC-21', async () => {
    await page.goto(testJatahUrl);
    await page.getByRole('tab', { name: 'Atur' }).click();
    await page.getByRole('button', { name: /Batalkan jatah/ }).click();
    await page.locator('#alasan').fill('Jatah dibatalkan untuk pengujian');
    await page.getByRole('button', { name: 'Ya, batalkan' }).click();
    await page.waitForLoadState('domcontentloaded');
    const canceled = await bodyText();
    await page.getByRole('tab', { name: 'Atur' }).click();
    await page.getByRole('button', { name: 'Aktifkan kembali jatah ini' }).click();
    await page.waitForLoadState('domcontentloaded');
    const restored = await bodyText();
    return { actual: `Setelah batal: ${canceled.match(/Dibatalkan/)?.[0] || 'status batal tidak terlihat'}; setelah aktifkan: ${restored.match(/Belum diambil|Baru diambil sebagian|Sudah diambil/)?.[0] || 'status aktif tidak terbaca'}`, pass: canceled.includes('Dibatalkan') && restored.includes('Belum diambil') };
  });

  await runCase('TC-22', async () => {
    await page.goto(`${baseUrl}/stok`);
    const before = await stockNumber();
    await page.getByRole('tab', { name: 'Terima gas' }).click();
    await page.locator('#jumlah').fill('20');
    await page.locator('#tanggal_terima').fill(today);
    await page.locator('#ket_terima').fill('Penerimaan QA 20 tabung');
    await page.getByRole('button', { name: 'Catat Penerimaan' }).click();
    await page.waitForLoadState('domcontentloaded');
    const actual = await bodyText();
    const after = await stockNumber();
    await page.getByRole('tab', { name: 'Stok sekarang' }).click();
    const history = await bodyText();
    return { actual: `${actual.match(/Gas datang, 20 tabung sudah dicatat\. Stok sekarang \d+ tabung\./)?.[0] || 'pesan penerimaan tidak ditemukan'}; stok ${before} -> ${after}; riwayat ${history.includes('Penerimaan QA 20 tabung') ? 'ada' : 'tidak ditemukan'}`, pass: actual.includes('20 tabung sudah dicatat') && after === before + 20 && history.includes('Penerimaan QA 20 tabung') };
  });

  await runCase('TC-23', async () => {
    await page.goto(`${baseUrl}/stok#terima`);
    const messages = [];
    for (const value of ['0', '-1']) {
      await page.goto(`${baseUrl}/stok#terima`);
      await page.locator('#jumlah').fill(value);
      await page.locator('#tanggal_terima').fill(today);
      await page.getByRole('button', { name: 'Catat Penerimaan' }).click();
      await page.waitForLoadState('domcontentloaded');
      const error = (await page.locator('.galat').allInnerTexts()).join(' ').trim();
      messages.push(`jumlah ${value}: ${error || 'form tetap ditampilkan tanpa pesan validasi'}`);
    }
    const actual = messages.join('; ');
    return { actual, pass: messages.every((message) => !message.endsWith('tanpa pesan validasi')) };
  });

  await runCase('TC-24', async () => {
    await page.goto(`${baseUrl}/stok#sesuai`);
    const before = await stockNumber();
    await page.locator('#stok_fisik').fill(String(before + 3));
    await page.locator('#alasan_sesuai').fill('Selisih hitung fisik QA');
    await page.getByRole('button', { name: 'Simpan Penyesuaian' }).click();
    await page.waitForLoadState('domcontentloaded');
    const actual = await bodyText();
    const after = await stockNumber();
    await page.getByRole('tab', { name: 'Stok sekarang' }).click();
    const history = await bodyText();
    return { actual: `${actual.match(/Jumlah stok sudah dibetulkan\. Sekarang ada \d+ tabung\./)?.[0] || 'pesan sukses tidak ditemukan'}; stok ${before} -> ${after}; alasan di riwayat ${history.includes('Selisih hitung fisik QA') ? 'ada' : 'tidak ditemukan'}`, pass: after === before + 3 && history.includes('Selisih hitung fisik QA') };
  });

  await runCase('TC-25', async () => {
    await page.goto(`${baseUrl}/stok#sesuai`);
    const current = await stockNumber();
    await page.locator('#stok_fisik').fill(String(current));
    const disabled = await page.getByRole('button', { name: 'Simpan Penyesuaian' }).isDisabled();
    const text = await bodyText();
    const message = text.match(/Tidak perlu dibetulkan[^.\n]*/i)?.[0] || text.match(/Hasil hitung sama[^.\n]*/i)?.[0] || '';
    return { actual: `Stok tercatat ${current}; tombol simpan ${disabled ? 'nonaktif' : 'aktif'}; pesan: ${message || 'pesan "tidak perlu dibetulkan" tidak terlihat'}`, pass: message.length > 0 };
  });

  await runCase('TC-26', async () => {
    await page.goto(`${baseUrl}/stok#sesuai`);
    const current = await stockNumber();
    await page.locator('#stok_fisik').fill(String(current + 2));
    await page.locator('#alasan_sesuai').fill('');
    await page.getByRole('button', { name: 'Simpan Penyesuaian' }).click();
    await page.waitForLoadState('domcontentloaded');
    const error = (await page.locator('.galat').allInnerTexts()).join(' ').trim();
    return { actual: error || 'tidak ada pesan validasi alasan yang terlihat', pass: error.length > 0 };
  });

  await runCase('TC-27', async () => {
    const date = new Date(Date.now() + 7 * 86400000).toISOString().slice(0, 10);
    await page.goto(`${baseUrl}/stok#jadwal`);
    await page.getByRole('button', { name: 'Catat jadwal baru' }).click();
    await page.locator('#tanggal_estimasi').fill(date);
    await page.locator('#status').selectOption('terjadwal');
    await page.locator('#perkiraan_jumlah').fill('20');
    await page.locator('#sumber_info').fill('Jadwal QA');
    await page.getByRole('button', { name: 'Catat Jadwal' }).click();
    await page.waitForLoadState('domcontentloaded');
    const created = await bodyText();
    await page.getByRole('link', { name: 'Ubah' }).first().click();
    await page.locator('#status').selectOption('tertunda');
    await page.getByRole('button', { name: 'Simpan Perubahan' }).click();
    await page.waitForLoadState('domcontentloaded');
    const updated = await bodyText();
    const scheduleCard = page.locator('section[aria-labelledby="h-jadwal"]');
    const row = scheduleCard.locator('div.rounded-2xl.border').filter({ hasText: 'Jadwal QA' });
    page.once('dialog', (dialog) => dialog.accept());
    await row.getByRole('button', { name: 'Hapus' }).click();
    await page.waitForLoadState('domcontentloaded');
    await page.waitForTimeout(300);
    const final = await bodyText();
    return { actual: `Tambah ${created.includes('Jadwal QA') ? 'tercatat' : 'tidak terlihat'}; ubah ${updated.includes('Tertunda') ? 'Tertunda' : 'status Tertunda tidak terlihat'}; hapus ${final.includes('Jadwal QA') ? 'masih terlihat' : 'hilang dari daftar'}`, pass: created.includes('Jadwal QA') && updated.includes('Tertunda') && !final.includes('Jadwal QA') };
  });

  await runCase('TC-28', async () => {
    await page.goto(`${baseUrl}/stok#jadwal`);
    await page.getByRole('button', { name: 'Catat jadwal baru' }).click();
    await page.locator('#tanggal_estimasi').fill('');
    await page.getByRole('button', { name: 'Catat Jadwal' }).click();
    await page.waitForLoadState('domcontentloaded');
    const error = (await page.locator('.galat').allInnerTexts()).join(' ').trim();
    return { actual: error || 'pesan validasi tanggal tidak terlihat', pass: error.length > 0 };
  });

  await runCase('TC-29', async () => {
    await page.goto(`${baseUrl}/stok#sesuai`);
    await page.locator('#stok_fisik').fill('0');
    await page.locator('#alasan_sesuai').fill('Pengujian peringatan stok habis');
    await page.getByRole('button', { name: 'Simpan Penyesuaian' }).click();
    await page.waitForLoadState('domcontentloaded');
    await page.goto(`${baseUrl}/beranda`);
    const actual = await bodyText();
    const alert = (await page.locator('[role="alert"]').allInnerTexts()).join(' ').replace(/\s+/g, ' ').trim();
    return { actual: alert || 'tidak ada peringatan stok di Beranda', pass: alert.includes('Stok habis') || alert.includes('stok tinggal 0') || alert.includes('stok tinggal 0 tabung') };
  });

  publicContext = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true });
  const publicPage = await publicContext.newPage();
  publicPage.setDefaultTimeout(15000);
  page = publicPage;

  await runCase('TC-30', async () => {
    await page.goto(baseUrl);
    await page.locator('#telepon').fill('0821-6633-9012');
    await page.getByRole('button', { name: 'Cek Jatah' }).click();
    await page.waitForLoadState('domcontentloaded');
    const text = await bodyText();
    const visibleResult = await page.locator('article').innerText();
    const excludesPrivate = !visibleResult.includes('0813-4410-7721') && !visibleResult.includes('Rp ') && !visibleResult.includes('Catatan');
    return { actual: `${visibleResult.replace(/\s+/g, ' ').trim()}; telepon/harga/catatan internal ${excludesPrivate ? 'tidak ditampilkan' : 'terlihat'}`, pass: visibleResult.includes('Pak Syahrul') && visibleResult.includes('Fikri') && visibleResult.includes('Masih') && excludesPrivate };
  });

  await runCase('TC-31', async () => {
    await page.goto(baseUrl);
    await page.locator('#telepon').fill('Nama Tidak Terdaftar 987');
    await page.getByRole('button', { name: 'Cek Jatah' }).click();
    await page.waitForLoadState('domcontentloaded');
    const text = await bodyText();
    const message = text.match(/Belum ada jatah aktif untuk nama atau nomor ini/)?.[0] || 'pesan belum ada jatah tidak terlihat';
    return { actual: message, pass: text.includes('Belum ada jatah aktif untuk nama atau nomor ini') };
  });

  await runCase('TC-32', async () => {
    await page.goto(baseUrl);
    await page.locator('#telepon').fill('0821-6633-9');
    await page.getByRole('button', { name: 'Cek Jatah' }).click();
    await page.waitForLoadState('domcontentloaded');
    const text = await bodyText();
    const noResult = text.includes('Belum ada jatah aktif untuk nama atau nomor ini');
    return { actual: noResult ? 'Belum ada jatah aktif untuk nama atau nomor ini' : `Hasil pencarian memuat data: ${(await page.locator('article').allInnerTexts()).join(' | ')}`, pass: noResult };
  });

  await runCase('TC-33', async () => {
    await page.goto(baseUrl);
    await page.locator('#telepon').fill('x');
    await page.getByRole('button', { name: 'Cek Jatah' }).click();
    await page.waitForLoadState('domcontentloaded');
    const errors = (await page.locator('[role="alert"]').allInnerTexts()).join(' ').trim();
    return { actual: errors || 'tidak ada pesan validasi input pendek', pass: errors.length > 0 };
  });

  await runCase('TC-34', async () => {
    await page.goto(baseUrl);
    const text = await bodyText();
    const status = text.match(/Gas tersedia|Stok menipis|Stok sedang habis/)?.[0] || 'status umum tidak terlihat';
    const hasSchedule = text.includes('Jadwal gas dari agen');
    const leaksExactStock = /Stok tabung isi\s+\d+\s+tabung/.test(text);
    return { actual: `${status}; jadwal ${hasSchedule ? 'ditampilkan' : 'tidak terlihat'}; angka stok pasti ${leaksExactStock ? 'muncul' : 'tidak muncul'}`, pass: status !== 'status umum tidak terlihat' && hasSchedule && !leaksExactStock };
  });

  await runCase('TC-35', async () => {
    const responses = [];
    for (let i = 1; i <= 13; i++) {
      await page.goto(baseUrl);
      await page.locator('#telepon').fill(`Uji throttle ${Date.now()} ${i}`);
      const responsePromise = page.waitForResponse((response) =>
        response.url().includes('/cek-jatah') && response.request().method() === 'POST',
      );
      await page.getByRole('button', { name: 'Cek Jatah' }).click();
      const response = await responsePromise;
      responses.push(response.status());
      await page.waitForLoadState('domcontentloaded').catch(() => {});
    }
    const actual = `Status HTTP 13 percobaan: ${responses.join(', ')}; 429 terjadi ${responses.filter((status) => status === 429).length} kali`;
    return { actual, pass: responses.includes(429) };
  });

  page = await ownerContext.newPage();
  page.setDefaultTimeout(15000);

  await runCase('TC-36', async () => {
    await page.goto(`${baseUrl}/akun`);
    await page.locator('#password_lama').fill('sandi_salah');
    await page.locator('#password').fill('kataSandiBaru987');
    await page.locator('#password_confirmation').fill('kataSandiBaru987');
    await page.getByRole('button', { name: 'Simpan Kata Sandi' }).click();
    await page.waitForLoadState('domcontentloaded');
    const wrong = (await page.locator('[role="alert"]').allInnerTexts()).join(' ').trim();
    await page.locator('#password_lama').fill('pangkalan123');
    await page.locator('#password').fill('kataSandiBaru987');
    await page.locator('#password_confirmation').fill('kataSandiBaru987');
    await page.getByRole('button', { name: 'Simpan Kata Sandi' }).click();
    await page.waitForLoadState('domcontentloaded');
    const success = await bodyText();
    const successMessage = success.match(/Kata sandi berhasil diganti\./)?.[0] || 'pesan sukses tidak terlihat';
    const passed = wrong.length > 0 && success.includes('Kata sandi berhasil diganti.');
    await page.locator('#password_lama').fill('kataSandiBaru987');
    await page.locator('#password').fill('pangkalan123');
    await page.locator('#password_confirmation').fill('pangkalan123');
    await page.getByRole('button', { name: 'Simpan Kata Sandi' }).click();
    await page.waitForLoadState('domcontentloaded');
    return { actual: `Sandi lama salah: ${wrong || 'tidak ada pesan'}; sandi benar: ${successMessage}; kredensial seeder dipulihkan`, pass: passed };
  });

  await runCase('TC-37', async () => {
    await page.goto(testJatahUrl);
    await page.reload();
    const actual = await bodyText();
    return { actual: `${actual.includes('Uji Jatah QA') ? 'Uji Jatah QA tetap tampil' : 'data jatah tidak ditemukan'}; status ${actual.match(/Belum diambil|Baru diambil sebagian|Sudah diambil/)?.[0] || 'tidak terbaca'}`, pass: actual.includes('Uji Jatah QA') };
  });

  await runCase('TC-38', async () => {
    const routes = [
      ['/beranda', 'Beranda'],
      ['/transaksi/baru', 'Catat Penjualan'],
      ['/riwayat', 'Riwayat'],
      ['/jatah', 'Jatah'],
      ['/stok', 'Stok & Jadwal'],
    ];
    const dimensions = [];
    for (const [route, label] of routes) {
      await page.goto(`${baseUrl}${route}`);
      const sizes = await page.evaluate(() => ({ viewport: window.innerWidth, document: document.documentElement.scrollWidth }));
      dimensions.push(`${label}: viewport ${sizes.viewport}px, halaman ${sizes.document}px`);
    }
    const allFit = dimensions.every((entry) => Number(entry.match(/halaman (\d+)px/)[1]) <= 390);
    return { actual: dimensions.join('; '), pass: allFit };
  });

  writeReport();
  await browser.close();
  console.log(`Laporan tersimpan: ${reportFile}`);
}

main().catch((error) => {
  console.error(error);
  writeReport();
  process.exitCode = 1;
});
