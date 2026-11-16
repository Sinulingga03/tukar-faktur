/**
 * Format angka ke format mata uang Rupiah
 */
export function formatRupiah(amount, withPrefix = true) {
    if (amount === null || amount === undefined || isNaN(amount)) {
        return withPrefix ? 'Rp 0' : '0';
    }
    const num = Math.round(Number(amount));
    const formatted = new Intl.NumberFormat('id-ID').format(num);
    return withPrefix ? `Rp ${formatted}` : formatted;
}

/**
 * Format tanggal ke format Indonesia: "19 Oktober 2026"
 */
export function formatTanggalIndo(dateStr) {
    if (!dateStr) return '-';
    try {
        const date = new Date(dateStr + 'T00:00:00+07:00'); // paksa GMT+07:00
        return new Intl.DateTimeFormat('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
            timeZone: 'Asia/Jakarta'
        }).format(date);
    } catch {
        return dateStr;
    }
}

/**
 * Konversi angka ke teks Terbilang Bahasa Indonesia
 * Contoh: 1500000 -> "Satu Juta Lima Ratus Ribu Rupiah"
 */
export function terbilang(n) {
    if (n === null || n === undefined || isNaN(n)) return 'Nol Rupiah';
    const num = Math.floor(Math.abs(Number(n)));
    if (num === 0) return 'Nol Rupiah';

    const bilangan = [
        '', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'
    ];

    function convert(val) {
        if (val < 12) {
            return bilangan[val];
        } else if (val < 20) {
            return convert(val - 10) + ' Belas';
        } else if (val < 100) {
            return convert(Math.floor(val / 10)) + ' Puluh ' + convert(val % 10);
        } else if (val < 200) {
            return 'Seratus ' + convert(val - 100);
        } else if (val < 1000) {
            return convert(Math.floor(val / 100)) + ' Ratus ' + convert(val % 100);
        } else if (val < 2000) {
            return 'Seribu ' + convert(val - 1000);
        } else if (val < 1000000) {
            return convert(Math.floor(val / 1000)) + ' Ribu ' + convert(val % 1000);
        } else if (val < 1000000000) {
            return convert(Math.floor(val / 1000000)) + ' Juta ' + convert(val % 1000000);
        } else if (val < 1000000000000) {
            return convert(Math.floor(val / 1000000000)) + ' Miliar ' + convert(val % 1000000000);
        } else if (val < 1000000000000000) {
            return convert(Math.floor(val / 1000000000000)) + ' Triliun ' + convert(val % 1000000000000);
        }
        return '';
    }

    const words = convert(num).replace(/\s+/g, ' ').trim();
    return words ? `${words} Rupiah` : 'Nol Rupiah';
}

/**
 * Helper URL dinamis yang menyesuaikan baseUrl Apache subdirectory atau localhost
 */
export function appUrl(path = '') {
    const base = window?.__pageProps?.baseUrl || '';
    if (typeof window !== 'undefined' && typeof window.route !== 'undefined') {
        // Jika parameter adalah nama route
        try {
            return window.route(path);
        } catch {}
    }
    const cleanPath = path.startsWith('/') ? path : `/${path}`;
    return `${base}${cleanPath}`;
}
// Static fallback holidays (Indonesia 2024-2026) - used when API unavailable
const STATIC_HOLIDAYS = {
    2024: ['2024-01-01', '2024-02-08', '2024-02-09', '2024-02-10', '2024-03-11', '2024-03-29', '2024-04-08', '2024-04-09', '2024-04-10', '2024-04-11', '2024-04-12', '2024-04-15', '2024-05-01', '2024-05-09', '2024-05-23', '2024-06-17', '2024-07-07', '2024-07-08', '2024-08-17', '2024-09-16', '2024-12-25'],
    2025: ['2025-01-01', '2025-01-27', '2025-01-28', '2025-01-29', '2025-03-28', '2025-03-29', '2025-03-30', '2025-03-31', '2025-04-01', '2025-04-02', '2025-04-03', '2025-04-04', '2025-04-05', '2025-04-06', '2025-05-01', '2025-05-12', '2025-05-29', '2025-06-06', '2025-06-07', '2025-06-27', '2025-07-06', '2025-08-17', '2025-09-05', '2025-12-25'],
    2026: ['2026-01-01', '2026-02-17', '2026-02-18', '2026-02-19', '2026-03-19', '2026-03-20', '2026-03-30', '2026-03-31', '2026-04-01', '2026-04-02', '2026-05-01', '2026-05-14', '2026-05-26', '2026-05-27', '2026-06-18', '2026-07-02', '2026-08-17', '2026-12-25'],
};

let holidayCache = new Map();

// Base-path aware URL builder: app may be served from a sub-directory
// (e.g. /tracking-invoice/public), so never hardcode root-absolute paths.
function apiUrl(name, params) {
    if (typeof window !== 'undefined' && typeof window.route === 'function') {
        try {
            return window.route(name, params);
        } catch (e) {
            console.warn(`[apiUrl] route "${name}" not found`, e);
        }
    }
    return null;
}

async function fetchHolidayDates(year) {
    if (holidayCache.has(year)) {
        return holidayCache.get(year);
    }

    try {
        const url = apiUrl('api.holidays.dates', { year });
        if (!url) throw new Error('route helper unavailable');
        const res = await fetch(url, { 
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        });
        if (res.ok) {
            const data = await res.json();
            const dates = new Set(data.dates || []);
            holidayCache.set(year, dates);
            return dates;
        }
    } catch (e) {
        console.warn(`Failed to fetch holidays for ${year}:`, e);
    }

    // Fallback to static data
    const staticDates = new Set(STATIC_HOLIDAYS[year] || []);
    holidayCache.set(year, staticDates);
    return staticDates;
}

/**
 * Calculate due date based on business days (exclude weekends + national holidays)
 * Async version - fetches holidays from API
 */
export async function calculateBusinessDueDateClient(startDateStr, topType, customDays = null) {
    if (!startDateStr) return '';
    const date = new Date(startDateStr);
    if (isNaN(date.getTime())) return '';

    if (!topType || topType.toString().toLowerCase() === 'cash') {
        return startDateStr;
    }

    const days = !isNaN(Number(topType)) ? parseInt(topType, 10) : (parseInt(customDays, 10) || 0);
    if (days <= 0) return startDateStr;

    // Fetch holidays for the year range
    const startYear = date.getFullYear();
    const endYear = startYear + 1;
    let holidayDates = new Set();

    for (const year of [startYear, endYear]) {
        const dates = await fetchHolidayDates(year);
        dates.forEach(d => holidayDates.add(d));
    }

    let added = 0;
    const cur = new Date(date);

    while (added < days) {
        cur.setDate(cur.getDate() + 1);
        const dayOfWeek = cur.getDay(); // 0 = Sunday, 6 = Saturday
        const dateStr = cur.toISOString().split('T')[0];

        if (dayOfWeek !== 0 && dayOfWeek !== 6 && !holidayDates.has(dateStr)) {
            added++;
        }
    }

    const year = cur.getFullYear();
    const month = String(cur.getMonth() + 1).padStart(2, '0');
    const day = String(cur.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

/**
 * Synchronous fallback (with cached/static holidays)
 * Skips weekends and holidays day-by-day (Business Days).
 */
export function calculateBusinessDueDateClientSync(startDateStr, topType, customDays = null) {
    if (!startDateStr) return '';
    const date = new Date(startDateStr + 'T00:00:00+07:00');
    if (isNaN(date.getTime())) return '';

    if (!topType || topType.toString().toLowerCase() === 'cash') {
        return startDateStr;
    }

    const days = !isNaN(Number(topType)) ? parseInt(topType, 10) : (parseInt(customDays, 10) || 0);
    if (days <= 0) return startDateStr;

    const startYear = date.getFullYear();
    const endYear = startYear + 1;
    let holidayDates = new Set();

    for (const year of [startYear, endYear]) {
        if (holidayCache.has(year)) {
            holidayCache.get(year).forEach(d => holidayDates.add(d));
        } else if (STATIC_HOLIDAYS[year]) {
            STATIC_HOLIDAYS[year].forEach(d => holidayDates.add(d));
        }
    }

    let added = 0;
    const cur = new Date(date);

    while (added < days) {
        cur.setDate(cur.getDate() + 1);
        const dayOfWeek = cur.getDay(); // 0 = Sun, 6 = Sat
        const dateStr = cur.toISOString().split('T')[0];

        if (dayOfWeek !== 0 && dayOfWeek !== 6 && !holidayDates.has(dateStr)) {
            added++;
        }
    }

    const year = cur.getFullYear();
    const month = String(cur.getMonth() + 1).padStart(2, '0');
    const day = String(cur.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

/**
 * Helper: format Date ke YYYY-MM-DD menggunakan zona WIB (+07:00)
 * Menghindari UTC-shift dari toISOString()
 */
function toWIBDateStr(date) {
    // Shift to WIB then extract date
    const wib = new Date(date.getTime() + 7 * 60 * 60 * 1000);
    const y = wib.getUTCFullYear();
    const m = String(wib.getUTCMonth() + 1).padStart(2, '0');
    const d = String(wib.getUTCDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

/**
 * Tambah hari kalender (Sabtu & Minggu ikut dihitung),
 * lalu maju ke hari kerja berikutnya jika hasilnya akhir pekan/libur.
 * Konsisten dengan BusinessDayCalculator::addCalendarDaysForward di backend.
 */
/**
 * Menghitung tanggal jatuh tempo berdasarkan hari kerja efektif (Senin-Jumat, skip libur nasional).
 * Perhitungan inklusif: hari terima (jika hari kerja) dihitung sebagai hari ke-1.
 * Contoh: terima Rabu 4 Nov 2026, TOP 7 hari kerja:
 *   H1: Rab 4 Nov
 *   H2: Kam 5 Nov
 *   H3: Jum 6 Nov
 *   (Sab 7 & Min 8 libur)
 *   H4: Sen 9 Nov
 *   H5: Sel 10 Nov
 *   H6: Rab 11 Nov
 *   H7: Kam 12 Nov => Jatuh tempo: 12 November 2026
 * Konsisten dengan BusinessDayCalculator::addBusinessDays di backend.
 */
export function calculateBusinessDueDateForward(startDateStr, topType, customDays = null) {
    if (!startDateStr) return '';

    // Parse as WIB midnight
    const date = new Date(startDateStr + 'T00:00:00+07:00');
    if (isNaN(date.getTime())) return '';

    if (!topType || topType.toString().toLowerCase() === 'cash') {
        return startDateStr;
    }

    const businessDays = !isNaN(Number(topType)) ? parseInt(topType, 10) : (parseInt(customDays, 10) || 0);
    if (businessDays <= 0) return startDateStr;

    // Kumpulkan holiday set dari cache/STATIC
    const startYear = new Date(date.getTime() + 7 * 60 * 60 * 1000).getUTCFullYear();
    let holidayDates = new Set();
    for (const year of [startYear, startYear + 1]) {
        if (holidayCache.has(year)) {
            holidayCache.get(year).forEach(d => holidayDates.add(d));
        } else if (STATIC_HOLIDAYS[year]) {
            STATIC_HOLIDAYS[year].forEach(d => holidayDates.add(d));
        }
    }

    const curr = new Date(date);
    let added = 0;

    // Inklusif: periksa apakah hari start_date adalah hari kerja
    const startDow = curr.getDay(); // 0=Min, 6=Sab
    const startIso = toWIBDateStr(curr);
    if (startDow !== 0 && startDow !== 6 && !holidayDates.has(startIso)) {
        added++;
    }

    while (added < businessDays) {
        curr.setDate(curr.getDate() + 1);
        const dow = curr.getDay();
        const iso = toWIBDateStr(curr);

        // Skip weekend & libur nasional
        if (dow === 0 || dow === 6 || holidayDates.has(iso)) {
            continue;
        }

        added++;
    }

    return toWIBDateStr(curr);
}

/**
 * Get recommended TOP options for a given start date
 */
export async function getTopOptions(startDateStr) {
    try {
        const url = apiUrl('api.holidays.top-options', { start_date: startDateStr });
        if (!url) throw new Error('route helper unavailable');
        const res = await fetch(url, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        });
        if (res.ok) {
            return await res.json();
        }
    } catch (e) {
        console.warn('Failed to fetch TOP options:', e);
    }
    return null;
}

/**
 * Check if a date is a holiday
 */
export async function isHoliday(dateStr) {
    try {
        const url = apiUrl('api.holidays.check', { date: dateStr });
        if (!url) throw new Error('route helper unavailable');
        const res = await fetch(url, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        });
        if (res.ok) {
            const data = await res.json();
            return data.is_holiday;
        }
    } catch (e) {
        // Fallback to static
        const year = new Date(dateStr).getFullYear();
        return STATIC_HOLIDAYS[year]?.includes(dateStr) ?? false;
    }
    return false;
}
