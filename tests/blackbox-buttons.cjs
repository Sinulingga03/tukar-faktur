const { chromium } = require('playwright');

(async () => {
    console.log('====================================================');
    console.log('   UJI BLACKBOX SEMUA TOMBOL APLIKASI TUKAR FAKTUR  ');
    console.log('====================================================\n');

    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext();
    const page = await context.newPage();

    const baseUrl = 'http://localhost/tracking-invoice/public';
    const testResults = [];

    function record(id, buttonName, moduleName, expected, actual, passed, details = '') {
        testResults.push({
            id,
            buttonName,
            moduleName,
            expected,
            actual,
            status: passed ? 'PASS' : 'FAIL',
            details
        });
        const badge = passed ? '✅ PASS' : '❌ FAIL';
        console.log(`${badge} [${id}] ${moduleName} -> ${buttonName}`);
        if (!passed || details) {
            console.log(`       Hasil: ${actual}`);
            if (details) console.log(`       Ket  : ${details}`);
        }
    }

    try {
        // -------------------------------------------------------------------
        // 1. UJI TOMBOL NAVBAR (HEADER)
        // -------------------------------------------------------------------
        console.log('\n--- 1. Uji Tombol Navigasi Utama (Header) ---');
        await page.goto(`${baseUrl}/receipts`);
        await page.waitForLoadState('networkidle');

        // TC-BTN-01: Nav '+ Buat Tukar Faktur'
        await Promise.all([
            page.waitForURL('**/receipts/create'),
            page.locator('nav a:has-text("Buat Tukar Faktur")').click(),
        ]);
        record('TC-BTN-01', 'Tombol "+ Buat Tukar Faktur" (Navbar)', 'Navbar',
            'Pindah ke rute /receipts/create', page.url(),
            page.url().includes('/receipts/create'));

        // TC-BTN-02: Nav 'Master Kop (7 PT/CV)'
        await Promise.all([
            page.waitForURL('**/companies'),
            page.locator('nav a:has-text("Master Kop")').click(),
        ]);
        record('TC-BTN-02', 'Tombol "Master Kop (7 PT/CV)" (Navbar)', 'Navbar',
            'Pindah ke rute /companies', page.url(),
            page.url().includes('/companies'));

        // TC-BTN-03: Nav 'Daftar Faktur'
        await Promise.all([
            page.waitForURL('**/receipts'),
            page.locator('nav a:has-text("Daftar Faktur")').click(),
        ]);
        record('TC-BTN-03', 'Tombol "Daftar Faktur" (Navbar)', 'Navbar',
            'Kembali ke rute /receipts', page.url(),
            page.url().endsWith('/receipts'));

        // -------------------------------------------------------------------
        // 2. UJI TOMBOL PADA HALAMAN DAFTAR (INDEX)
        // -------------------------------------------------------------------
        console.log('\n--- 2. Uji Tombol Halaman Daftar Faktur (Index) ---');

        // TC-BTN-04: CTA Utama "+ Buat Tukar Faktur Baru"
        await Promise.all([
            page.waitForURL('**/receipts/create'),
            page.locator('main a:has-text("Buat Tukar Faktur Baru")').click(),
        ]);
        record('TC-BTN-04', 'Tombol CTA "+ Buat Tukar Faktur Baru"', 'Daftar Faktur',
            'Membuka form pembuatan faktur baru', page.url(),
            page.url().includes('/receipts/create'));

        // Kembali ke Index
        await page.goto(`${baseUrl}/receipts`);
        await page.waitForLoadState('networkidle');

        // TC-BTN-05: Tombol Filter Badge Perusahaan 'SIM'
        await Promise.all([
            page.waitForResponse(res => res.url().includes('company_code=SIM')),
            page.locator('div button:has-text("SIM")').click(),
        ]);
        await page.waitForTimeout(500);
        const rowsSim = await page.locator('tbody tr').count();
        record('TC-BTN-05', 'Tombol Filter Badge "SIM (PT)"', 'Daftar Faktur',
            'Filter tabel menampilkan data entitas SIM', `Menampilkan ${rowsSim} baris data`,
            rowsSim >= 1 && page.url().includes('company_code=SIM'));

        // TC-BTN-06: Tombol Filter Badge 'Semua (7)'
        await Promise.all([
            page.waitForResponse(res => res.url().includes('/receipts')),
            page.locator('div button:has-text("Semua (7)")').click(),
        ]);
        await page.waitForTimeout(500);
        const rowsAll = await page.locator('tbody tr').count();
        record('TC-BTN-06', 'Tombol Filter Badge "Semua (7)"', 'Daftar Faktur',
            'Reset filter menampilkan seluruh transaksi', `Menampilkan ${rowsAll} baris data`,
            rowsAll >= 2);

        // TC-BTN-07: Tombol Baris 'Cetak A4'
        const cetakBtn = page.locator('tbody tr').first().locator('a[title*="Cetak A4"]');
        await Promise.all([
            page.waitForURL('**/preview'),
            cetakBtn.click(),
        ]);
        record('TC-BTN-07', 'Tombol Baris "Cetak A4"', 'Daftar Faktur',
            'Membuka lembar pratinjau A4 dokumen', page.url(),
            page.url().includes('/preview'));

        // Kembali ke Index
        await page.goto(`${baseUrl}/receipts`);
        await page.waitForLoadState('networkidle');

        // TC-BTN-08: Tombol Baris 'Edit'
        const editRowBtn = page.locator('tbody tr').first().locator('a[title*="Edit Formulir"]');
        await Promise.all([
            page.waitForURL('**/edit'),
            editRowBtn.click(),
        ]);
        record('TC-BTN-08', 'Tombol Baris "Edit" (Ikon Pensil)', 'Daftar Faktur',
            'Membuka halaman edit lengkap formulir', page.url(),
            page.url().includes('/edit'));

        // -------------------------------------------------------------------
        // 3. UJI TOMBOL PADA FORM BUAT TUKAR FAKTUR (CREATE)
        // -------------------------------------------------------------------
        console.log('\n--- 3. Uji Tombol Form Pembuatan (Create) ---');
        await page.goto(`${baseUrl}/receipts/create`);
        await page.waitForLoadState('networkidle');

        // TC-BTN-09: Tombol Pemilihan Kop Surat (NMS)
        await Promise.all([
            page.waitForResponse(res => res.url().includes('api/next-number')),
            page.locator('button:has-text("NMS")').click(),
        ]);
        await page.waitForTimeout(300);
        const receiptInputVal = await page.locator('input[placeholder="TTF/SIM/001/X/2026"]').inputValue();
        record('TC-BTN-09', 'Tombol Pemilihan Kop Perusahaan ("NMS")', 'Form Buat Faktur',
            'Nomor surat ter-generate otomatis dengan kode NMS', receiptInputVal,
            receiptInputVal.includes('/NMS/'));

        // TC-BTN-10: Tombol Pemilihan Kop Surat (APT)
        await Promise.all([
            page.waitForResponse(res => res.url().includes('api/next-number')),
            page.locator('button:has-text("APT")').click(),
        ]);
        await page.waitForTimeout(300);
        const receiptAptVal = await page.locator('input[placeholder="TTF/SIM/001/X/2026"]').inputValue();
        record('TC-BTN-10', 'Tombol Pemilihan Kop Perusahaan ("APT")', 'Form Buat Faktur',
            'Nomor surat ter-generate otomatis dengan kode APT', receiptAptVal,
            receiptAptVal.includes('/APT/'));

        // TC-BTN-11: Tombol "+ Tambah Baris Invoice"
        const initialItemRows = await page.locator('text=Baris #').count();
        await page.locator('button:has-text("+ Tambah Baris Invoice")').click();
        await page.waitForTimeout(300);
        const afterAddItemRows = await page.locator('text=Baris #').count();
        record('TC-BTN-11', 'Tombol "+ Tambah Baris Invoice"', 'Form Buat Faktur',
            'Menambah 1 baris rincian invoice baru', `Dari ${initialItemRows} menjadi ${afterAddItemRows} baris`,
            afterAddItemRows === initialItemRows + 1);

        // TC-BTN-12: Tombol "Hapus Baris"
        await page.locator('button:has-text("Hapus Baris")').first().click();
        await page.waitForTimeout(300);
        const afterRemoveRows = await page.locator('text=Baris #').count();
        record('TC-BTN-12', 'Tombol "Hapus Baris"', 'Form Buat Faktur',
            'Menghapus 1 baris rincian invoice', `Menjadi ${afterRemoveRows} baris`,
            afterRemoveRows === initialItemRows);

        // TC-BTN-13: Tombol "Batal"
        await Promise.all([
            page.waitForURL(url => url.pathname.endsWith('/receipts')),
            page.locator('a:has-text("Batal")').click(),
        ]);
        record('TC-BTN-13', 'Tombol "Batal"', 'Form Buat Faktur',
            'Membatalkan input dan kembali ke daftar transaksi', page.url(),
            page.url().endsWith('/receipts'));

        // -------------------------------------------------------------------
        // 4. UJI SUBMIT FORM & REDIRECT KE PREVIEW
        // -------------------------------------------------------------------
        console.log('\n--- 4. Uji Tombol Submit Form (Create -> Preview) ---');
        await page.goto(`${baseUrl}/receipts/create`);
        await page.waitForLoadState('networkidle');

        // Pilih PT SLM
        await page.locator('button:has-text("SLM")').click();
        await page.waitForTimeout(400);

        // Isi form
        await page.locator('input[placeholder*="Sumber Bahari"]').fill('PT. Dwi Samudra Teknik');
        await page.locator('input[placeholder*="mengantar berkas"]').fill('Ridwan Kamil');
        await page.locator('input[placeholder*="0812-xxxx"]').fill('0812-9988-1122');
        await page.locator('input[placeholder*="INV-001"]').fill('INV/DST/2026/01');
        await page.locator('input[placeholder="No Faktur Pajak / E-Faktur"]').fill('010.002-26.11112222');
        await page.locator('input[placeholder="0"]').fill('18500000');

        // TC-BTN-14: Tombol "Simpan & Buka Lembar Cetak A4"
        await Promise.all([
            page.waitForURL('**/preview'),
            page.locator('button[type="submit"]:has-text("Simpan & Buka Lembar Cetak A4")').click(),
        ]);
        const urlAfterSubmit = page.url();
        record('TC-BTN-14', 'Tombol Submit "Simpan & Buka Lembar Cetak A4"', 'Form Buat Faktur',
            'Data tersimpan ke database & redirect ke halaman Preview A4', urlAfterSubmit,
            urlAfterSubmit.includes('/preview'));

        // -------------------------------------------------------------------
        // 5. UJI TOMBOL PADA HALAMAN PRATINJAU CETAK A4 (PREVIEW)
        // -------------------------------------------------------------------
        console.log('\n--- 5. Uji Tombol Lembar Pratinjau Cetak & Live Edit (Preview) ---');

        // TC-BTN-15: Tombol Toggle "Aktifkan Mode Edit Langsung"
        const toggleEditBtn = page.locator('button:has-text("Mode Edit")');
        await toggleEditBtn.click();
        await page.waitForTimeout(500);
        const isInputVisible = await page.locator('input[value*="PT. Dwi Samudra Teknik"]').isVisible();
        record('TC-BTN-15', 'Tombol Toggle "Aktifkan Mode Edit Langsung"', 'Preview A4',
            'Input editable aktif di atas lembar A4', isInputVisible ? 'Mode Edit Aktif' : 'Input belum aktif',
            isInputVisible);

        // TC-BTN-16: Tombol Toggle Kembali "Kunci Tampilan Pratinjau"
        const lockBtn = page.locator('button:has-text("Kunci Tampilan Pratinjau")');
        await lockBtn.click();
        await page.waitForTimeout(500);
        const isTextClean = await page.locator('text=PT. Dwi Samudra Teknik').isVisible();
        record('TC-BTN-16', 'Tombol "Kunci Tampilan Pratinjau"', 'Preview A4',
            'Kembali ke tampilan rapi bersih siap cetak tanpa input border', isTextClean ? 'Tampilan Bersih' : 'Masih Edit',
            isTextClean);

        // Aktifkan kembali mode edit untuk uji tombol inline
        await toggleEditBtn.click();
        await page.waitForTimeout(500);

        // TC-BTN-17: Tombol "+ Tambah Baris" pada Preview
        const previewRowsBefore = await page.locator('tbody tr').count();
        await page.locator('button:has-text("+ Tambah Baris")').click();
        await page.waitForTimeout(800);
        const previewRowsAfter = await page.locator('tbody tr').count();
        record('TC-BTN-17', 'Tombol "+ Tambah Baris" (Inline Preview)', 'Preview A4',
            'Menambah 1 baris tagihan baru langsung di lembar preview & DB', `Dari ${previewRowsBefore} menjadi ${previewRowsAfter} baris`,
            previewRowsAfter === previewRowsBefore + 1);

        // TC-BTN-18: Tombol Hapus Baris (Ikon Tong Sampah pada Preview)
        page.on('dialog', async dialog => {
            await dialog.accept();
        });
        const trashBtn = page.locator('tbody tr button:has(svg)').first();
        await trashBtn.click();
        await page.waitForTimeout(800);
        const previewRowsFinal = await page.locator('tbody tr').count();
        record('TC-BTN-18', 'Tombol Hapus Baris (Inline Preview)', 'Preview A4',
            'Menghapus baris tagihan dari preview & database', `Kembali menjadi ${previewRowsFinal} baris`,
            previewRowsFinal === previewRowsBefore);

        // TC-BTN-19: Tombol "Upload Berkas" (Buka Modal)
        await page.locator('button:has-text("Upload Berkas")').click();
        await page.waitForTimeout(400);
        const isModalVisible = await page.locator('text=Upload Berkas Lampiran Pendukung').isVisible();
        record('TC-BTN-19', 'Tombol "Upload Berkas" (Buka Modal)', 'Preview A4',
            'Modal dialog upload berkas terbuka', isModalVisible ? 'Modal Muncul' : 'Modal Tidak Muncul',
            isModalVisible);

        // TC-BTN-20: Tombol "Batal" pada Modal Upload
        await page.locator('div[class*="fixed"] button:has-text("Batal")').click();
        await page.waitForTimeout(400);
        const isModalClosed = !(await page.locator('text=Upload Berkas Lampiran Pendukung').isVisible());
        record('TC-BTN-20', 'Tombol "Batal" pada Modal Upload', 'Preview A4',
            'Modal dialog tertutup kembali', isModalClosed ? 'Modal Tertutup' : 'Modal Masih Terbuka',
            isModalClosed);

        // TC-BTN-21: Tombol "Kembali" pada Preview
        await Promise.all([
            page.waitForURL('**/receipts'),
            page.locator('a:has-text("Kembali")').first().click(),
        ]);
        record('TC-BTN-21', 'Tombol "Kembali" (Preview Toolbar)', 'Preview A4',
            'Navigasi kembali ke halaman daftar faktur', page.url(),
            page.url().endsWith('/receipts'));

        // -------------------------------------------------------------------
        // 6. UJI TOMBOL PADA HALAMAN MASTER KOP (COMPANIES)
        // -------------------------------------------------------------------
        console.log('\n--- 6. Uji Tombol Master Kop (7 PT/CV) ---');
        await page.goto(`${baseUrl}/companies`);
        await page.waitForLoadState('networkidle');

        // TC-BTN-22: Tombol "Ubah Data" pada kartu PT/CV
        const editCompBtn = page.locator('button:has-text("Ubah Data")').first();
        await editCompBtn.click();
        await page.waitForTimeout(400);
        const isCompModalVisible = await page.locator('text=Edit Kop Surat').isVisible();
        record('TC-BTN-22', 'Tombol "Ubah Data" Kartu Perusahaan', 'Master Kop',
            'Membuka modal edit profil dan kop PT/CV', isCompModalVisible ? 'Modal Terbuka' : 'Modal Gagal Terbuka',
            isCompModalVisible);

        // TC-BTN-23: Tombol "Batal" pada Modal Perusahaan
        await page.locator('div[class*="fixed"] button:has-text("Batal")').click();
        await page.waitForTimeout(400);
        const isCompModalClosed = !(await page.locator('text=Edit Kop Surat').isVisible());
        record('TC-BTN-23', 'Tombol "Batal" Modal Edit Perusahaan', 'Master Kop',
            'Modal edit tertutup tanpa mengubah data', isCompModalClosed ? 'Modal Tertutup' : 'Modal Masih Ada',
            isCompModalClosed);

        // TC-BTN-24: Tombol "Kembali ke Faktur"
        await Promise.all([
            page.waitForURL('**/receipts'),
            page.locator('a:has-text("Kembali ke Faktur")').click(),
        ]);
        record('TC-BTN-24', 'Tombol "Kembali ke Faktur"', 'Master Kop',
            'Navigasi kembali ke daftar transaksi tukar faktur', page.url(),
            page.url().endsWith('/receipts'));

    } catch (err) {
        console.error('Error saat uji blackbox:', err);
    } finally {
        await browser.close();
    }

    // Summary
    const total = testResults.length;
    const passed = testResults.filter(r => r.status === 'PASS').length;
    const failed = total - passed;

    console.log('\n====================================================');
    console.log(`RINGKASAN UJI BLACKBOX TOMBOL: ${passed}/${total} LULUS (${((passed/total)*100).toFixed(0)}%)`);
    console.log(`PASS : ${passed}`);
    console.log(`FAIL : ${failed}`);
    console.log('====================================================\n');
})();
