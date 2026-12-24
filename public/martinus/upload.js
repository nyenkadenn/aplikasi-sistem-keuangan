document.addEventListener('DOMContentLoaded', function () {
    const uploadForm = document.getElementById('uploadFinancialForm');
    const fileInput = document.getElementById('financialFileInput');
    const fileLabel = document.getElementById('selectedFileLabel');
    const fileNameClient = document.getElementById('fileNameClientInput');
    const previewBadge = document.getElementById('instantPreviewBadge');
    const rowCountSpan = document.getElementById('instantRowCount');
    const sheetInfoP = document.getElementById('instantSheetInfo');
    const sheetSelectorWrap = document.getElementById('sheetSelectorWrap');
    const sheetSelector = document.getElementById('sheetSelector');
    const importModeSelect = document.getElementById('importModeSelect');
    const submitBtn = document.getElementById('submitUploadBtn');
    const ajaxErrorBox = document.getElementById('ajaxErrorBox');
    const progressWrap = document.getElementById('uploadProgressWrap');
    const progressBar = document.getElementById('uploadProgressBar');
    const progressPct = document.getElementById('uploadProgressPct');
    const progressText = document.getElementById('uploadProgressText');

    const CHUNK_URL = uploadForm.dataset.chunk;
    const CSRF_TOKEN = uploadForm.querySelector('[name="_token"]')?.value;

    let parsedBySheet = Object.create(null);
    let activeCombinedRows = [];
    let currentFileBaseName = '';

    const HEADER_KEYWORDS = ['tanggal', 'tgl', 'date', 'keterangan', 'uraian', 'masuk', 'keluar', 'pemasukan', 'pengeluaran', 'nominal', 'jumlah', 'amount'];

    function showError(msg) {
        ajaxErrorBox.textContent = msg;
        ajaxErrorBox.classList.remove('hidden');
        ajaxErrorBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function toBase64Utf8(str) {
        const bytes = new TextEncoder().encode(str);
        let binString = '';
        for (let i = 0; i < bytes.byteLength; i++) {
            binString += String.fromCharCode(bytes[i]);
        }
        return btoa(binString);
    }

    function formatCellDate(cell) {
        if (cell instanceof Date && !isNaN(cell.getTime())) {
            const y = cell.getFullYear();
            const m = String(cell.getMonth() + 1).padStart(2, '0');
            const d = String(cell.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        }
        return cell !== null && cell !== undefined ? String(cell).trim() : '';
    }

    function extractRowsFromSheet(sheet, sheetName) {
        const matrix = XLSX.utils.sheet_to_json(sheet, { header: 1, defval: '', raw: true });
        if (!matrix || matrix.length < 2) return [];

        let headerIdx = 0;
        for (let i = 0; i < Math.min(15, matrix.length); i++) {
            let matches = 0;
            for (let c = 0; c < matrix[i].length; c++) {
                const val = String(matrix[i][c] || '').trim().toLowerCase();
                if (HEADER_KEYWORDS.includes(val)) matches++;
            }
            if (matches >= 2) {
                headerIdx = i;
                break;
            }
        }

        const headers = matrix[headerIdx].map(h => String(h || '').trim());
        const out = [];

        for (let r = headerIdx + 1; r < matrix.length; r++) {
            const row = matrix[r];
            if (!row || row.length === 0) continue;

            const obj = Object.create(null);
            obj._sheet = sheetName;
            let nonEmpty = 0;
            for (let c = 0; c < headers.length; c++) {
                const key = headers[c];
                if (!key) continue;
                const formatted = formatCellDate(row[c]);
                if (formatted !== '') {
                    obj[key] = formatted;
                    nonEmpty++;
                }
            }
            if (nonEmpty >= 2) {
                out.push(obj);
            }
        }
        return out;
    }

    function rebuildPayload() {
        const selected = sheetSelector.value;
        let combined = [];
        let activeSheetNames = [];

        Object.keys(parsedBySheet).forEach(function (sName) {
            if (selected === '__ALL__' || selected === sName) {
                if (parsedBySheet[sName].length > 0) {
                    combined = combined.concat(parsedBySheet[sName]);
                    activeSheetNames.push(sName);
                }
            }
        });

        activeCombinedRows = combined;
        fileNameClient.value = selected === '__ALL__'
            ? currentFileBaseName
            : (currentFileBaseName + ' [Sheet ' + selected + ']');

        if (combined.length > 0) {
            rowCountSpan.textContent = combined.length + ' baris dari ' + activeSheetNames.length + ' lembar (' + activeSheetNames.join(', ') + ')';
            sheetInfoP.textContent = 'Periksa pilihan impor sebelum memproses file.';
            previewBadge.classList.remove('hidden');
            ajaxErrorBox.classList.add('hidden');
        } else {
            previewBadge.classList.add('hidden');
        }
    }

    if (fileInput) {
        fileInput.addEventListener('change', function (e) {
            const file = e.target.files[0];
            previewBadge.classList.add('hidden');
            sheetSelectorWrap.classList.add('hidden');
            ajaxErrorBox.classList.add('hidden');
            activeCombinedRows = [];
            fileLabel.textContent = 'Pilih atau seret file ke sini';
            fileNameClient.value = '';
            if (!file) return;
            if (file.size > 10 * 1024 * 1024 || !/\.(csv|xlsx?|json|txt)$/i.test(file.name)) {
                fileInput.value = '';
                showError('Pilih file Excel, CSV, atau JSON dengan ukuran maksimal 10 MB.');
                return;
            }

            currentFileBaseName = file.name;
            fileLabel.textContent = file.name;
            fileNameClient.value = file.name;
            parsedBySheet = Object.create(null);
            activeCombinedRows = [];

            const ext = (file.name.split('.').pop() || '').toLowerCase();

            // Jika file JSON, baca langsung teksnya
            if (ext === 'json') {
                const reader = new FileReader();
                reader.onload = function (evt) {
                    if (fileInput.files[0] !== file) return;
                    try {
                        const arr = JSON.parse(evt.target.result);
                        if (Array.isArray(arr)) {
                            parsedBySheet = { 'JSON': arr };
                            sheetSelectorWrap.classList.add('hidden');
                            sheetSelector.innerHTML = '<option value="__ALL__">Semua Data</option>';
                            rebuildPayload();
                        }
                    } catch (err) {
                        console.warn('JSON parse fallback:', err);
                    }
                };
                reader.readAsText(file);
                return;
            }

            if (typeof XLSX !== 'undefined') {
                const reader = new FileReader();
                reader.onload = function (evt) {
                    if (fileInput.files[0] !== file) return;
                    try {
                        const data = new Uint8Array(evt.target.result);
                        // CSV dibaca sebagai teks UTF-8 agar 05/01/2025 dan 250.000 tidak ditafsirkan dengan format Amerika.
                        const isText = ext === 'csv' || ext === 'txt';
                        const workbook = XLSX.read(data, { type: 'array', cellDates: true, ...(isText ? { raw: true, codepage: 65001 } : {}) });

                        sheetSelector.innerHTML = '<option value="__ALL__">Semua lembar (' + workbook.SheetNames.length + ' lembar)</option>';

                        workbook.SheetNames.forEach(function (sName) {
                            const rows = extractRowsFromSheet(workbook.Sheets[sName], sName);
                            parsedBySheet[sName] = rows;
                            const opt = document.createElement('option');
                            opt.value = sName;
                            opt.textContent = 'Lembar ' + sName + ' (' + rows.length + ' baris)';
                            sheetSelector.appendChild(opt);
                        });

                        if (workbook.SheetNames.length > 1) {
                            sheetSelectorWrap.classList.remove('hidden');
                        } else {
                            sheetSelectorWrap.classList.add('hidden');
                        }

                        rebuildPayload();
                    } catch (err) {
                        console.warn('Fallback ke parser server:', err);
                    }
                };
                reader.readAsArrayBuffer(file);
            }
        });
    }

    if (sheetSelector) {
        sheetSelector.addEventListener('change', rebuildPayload);
    }

    // Pertahankan ukuran paket impor serverless.
    if (uploadForm) {
        uploadForm.addEventListener('submit', async function (e) {
            if (activeCombinedRows.length === 0) {
                if (!fileInput.files || fileInput.files.length === 0) {
                    e.preventDefault();
                    showError('Silakan pilih file keuangan (.xlsx, .xls, .csv, atau .json) terlebih dahulu.');
                }
                return; // fallback ke submit form server-side biasa bila SheetJS tidak aktif
            }

            e.preventDefault();
            ajaxErrorBox.classList.add('hidden');
            submitBtn.disabled = true;
            fileInput.disabled = sheetSelector.disabled = importModeSelect.disabled = true;
            submitBtn.textContent = 'Menyimpan data…';
            progressWrap.classList.remove('hidden');

            const CHUNK_SIZE = 35;
            const totalChunks = Math.ceil(activeCombinedRows.length / CHUNK_SIZE);
            let uploadId = null;
            let carryDate = null;
            let redirectUrl = null;

            try {
                for (let idx = 0; idx < totalChunks; idx++) {
                    const slice = activeCombinedRows.slice(idx * CHUNK_SIZE, (idx + 1) * CHUNK_SIZE);
                    const isLast = (idx === totalChunks - 1);
                    const pct = Math.round(((idx + 1) / totalChunks) * 100);

                    progressText.textContent = `Menyimpan paket ${idx + 1} dari ${totalChunks}...`;
                    progressPct.textContent = pct + '%';
                    progressBar.style.width = pct + '%';

                    const bodyParams = new URLSearchParams();
                    bodyParams.append('_token', CSRF_TOKEN);
                    if (uploadId) bodyParams.append('upload_id', uploadId);
                    if (carryDate) bodyParams.append('carry_date', carryDate);
                    bodyParams.append('file_name', fileNameClient.value || currentFileBaseName || 'Laporan Keuangan.xlsx');
                    bodyParams.append('import_mode', importModeSelect.value);
                    bodyParams.append('is_last', isLast ? '1' : '0');
                    bodyParams.append('chunk_b64', toBase64Utf8(JSON.stringify(slice)));

                    const resp = await fetch(CHUNK_URL, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                            'X-CSRF-TOKEN': CSRF_TOKEN
                        },
                        body: bodyParams.toString()
                    });

                    const rawText = await resp.text();
                    let result = null;
                    try {
                        result = JSON.parse(rawText);
                    } catch (parseErr) {
                        throw new Error('Server mengembalikan respons tak terduga (HTTP ' + resp.status + '): ' + rawText.substring(0, 180));
                    }

                    if (!resp.ok || !result.ok) {
                        throw new Error(result.message || ('Gagal menyimpan paket ' + (idx + 1) + ' (HTTP ' + resp.status + ')'));
                    }

                    uploadId = result.upload_id;
                    carryDate = result.carry_date;
                    redirectUrl = result.redirect_url;
                }

                progressText.textContent = 'Selesai! Memuat tabel transaksi...';
                window.location.href = redirectUrl || '/upload-keuangan?ok=1';
            } catch (err) {
                showError(err.message);
                submitBtn.disabled = false;
                fileInput.disabled = sheetSelector.disabled = importModeSelect.disabled = false;
                submitBtn.textContent = 'Proses file';
                progressWrap.classList.add('hidden');
            }
        });
    }

    // Filter pencarian langsung di tabel pembaca file
    const searchInput = document.getElementById('searchFileRows');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const q = this.value.toLowerCase();
            let count = 0;
            document.querySelectorAll('.file-data-row').forEach(function (tr) {
                tr.hidden = !tr.textContent.toLowerCase().includes(q);
                if (!tr.hidden) count++;
            });
            document.getElementById('file-empty').hidden = count > 0;
        });
    }
});
