<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Formulir Pengajuan Cuti</title>
    <link rel="icon" type="image/png" sizes="16x16" href="https://sso.tanobel.net/asset/img/logo.png">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Times New Roman", Times, serif;
            background: white;
            color: #000;
            margin: 0;
            padding: 0;
        }

        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }

            @page {
                size: A4 portrait;
                margin: 0;
            }

            html, body {
                width: 210mm;
                height: 297mm;
                margin: 0;
                padding: 0;
            }

            .page {
                width: 210mm;
                height: 297mm;
                page-break-after: always;
                position: relative;
                background: white;
                padding: 0;
                margin: 0;
            }

            .page:last-child {
                page-break-after: auto;
            }

            .page::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                width: 210mm;
                height: 120px;
                background-image: url('https://fos01.kobin.co.id/images/bg/header-new.jpeg');
                background-size: 210mm auto;
                background-repeat: no-repeat;
                background-position: top center;
                z-index: 1;
                display: block;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .page::after {
                content: '';
                position: absolute;
                bottom: 0;
                right: 0;
                width: 350px;
                height: 350px;
                background-image: url('https://fos01.kobin.co.id/images/bg/footer-new2.png');
                background-size: contain;
                background-repeat: no-repeat;
                background-position: bottom right;
                opacity: 0.15;
                z-index: 1;
                display: block;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .page-content {
                position: relative;
                z-index: 10;
                padding: 130px 20mm 50px 20mm;
                min-height: 297mm;
            }

            .no-print,
            .action-buttons {
                display: none !important;
            }

        }

        @media screen {
            body {
                background-color: #f3f4f6;
                margin: 0;
                padding: 20px;
            }

            .page {
                max-width: 210mm;
                width: 210mm;
                min-height: 297mm;
                margin: 20px auto;
                background: white;
                box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
                border-radius: 8px;
                position: relative;
                overflow: hidden;
            }

            .page::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 120px;
                background-image: url('https://fos01.kobin.co.id/images/bg/header-new.jpeg');
                background-size: cover;
                background-repeat: no-repeat;
                background-position: top center;
                z-index: 1;
                display: block;
            }

            .page::after {
                content: '';
                position: absolute;
                bottom: 0;
                right: 0;
                width: 350px;
                height: 350px;
                background-image: url('https://fos01.kobin.co.id/images/bg/footer-new2.png');
                background-size: contain;
                background-repeat: no-repeat;
                background-position: bottom right;
                opacity: 0.15;
                z-index: 1;
                display: block;
            }

            .page-content {
                position: relative;
                z-index: 10;
                padding: 140px 30px 50px 30px;
                min-height: 297mm;
            }

            .action-buttons {
                position: fixed;
                bottom: 20px;
                right: 20px;
                z-index: 1000;
                display: flex;
                gap: 10px;
                background: white;
                padding: 15px;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            }

            .btn {
                padding: 10px 20px;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                font-weight: 500;
                font-family: Arial, sans-serif;
                font-size: 14px;
                transition: all 0.3s ease;
            }

            .btn-print {
                background-color: #28a745;
                color: white;
            }

            .btn-print:hover {
                background-color: #218838;
            }

            .btn-back {
                background-color: #6c757d;
                color: white;
            }

            .btn-back:hover {
                background-color: #5a6268;
            }
        }

        /* ===== Form content ===== */
        .form-title {
            font-size: 15pt;
            font-weight: bold;
            text-align: center;
            letter-spacing: 0.2px;
            margin-bottom: 14px;
        }

        .form-table {
            width: 76%;
            margin: 0 auto 18px auto;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .form-table td,
        .form-table th {
            border: 1px solid #000;
            padding: 4px 8px;
            font-size: 11pt;
            text-align: left;
            vertical-align: middle;
            line-height: 1.35;
        }

        .form-table th {
            font-weight: bold;
            text-align: center;
        }

        .form-table .label-cell {
            width: 38%;
        }

        .form-table .value-cell {
            width: 62%;
            word-break: break-word;
        }

        .jenis-table .jenis-cell {
            width: 46%;
            vertical-align: top;
            padding: 5px 10px;
        }

        .jenis-table .periode-cell {
            width: 54%;
            vertical-align: top;
            padding: 5px 10px;
        }

        .jenis-option {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 4px 0;
        }

        .checkbox {
            display: inline-block;
            width: 12px;
            height: 12px;
            border: 1px solid #000;
            position: relative;
            flex-shrink: 0;
            vertical-align: middle;
        }

        .checkbox.checked::after {
            content: '';
            position: absolute;
            left: 3px;
            top: -2px;
            width: 4px;
            height: 9px;
            border: solid #000;
            border-width: 0 2px 2px 0;
            transform: rotate(45deg);
        }

        .periode-cell .field {
            line-height: 1.55;
        }

        .periode-cell .fvalue {
            font-weight: normal;
        }

        .tanggal-pengajuan {
            width: 76%;
            margin: 22px auto 0 auto;
            padding-left: 2mm;
        }

        .tanggal-pengajuan-value {
            display: inline-block;
            font-family: "Times New Roman", Times, serif;
            font-size: 11pt;
            border-bottom: 1px solid #000;
            color: #000;
            padding: 2px 10px 1px 10px;
            text-align: center;
            line-height: 1.3;
        }

        .sign-table {
            width: 84%;
            margin: 42px auto 0 auto;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .sign-table td {
            width: 33.333%;
            text-align: center;
            vertical-align: top;
            padding: 0 8px;
            font-size: 11pt;
            line-height: 1.5;
        }

        .sign-label {
            margin-bottom: 10px;
        }

        .sign-status {
            font-weight: bold;
        }

        .sign-status.approved {
            color: #16a34a;
        }

        .sign-status.pending {
            color: #6b7280;
            font-weight: normal;
        }

        .sign-status.rejected {
            color: #dc2626;
        }

        .sign-date,
        .sign-name {
            color: #000;
            min-height: 16px;
        }

        .error-box {
            display: none;
            margin: 40px auto;
            max-width: 500px;
            padding: 18px 20px;
            border: 1px solid #fca5a5;
            border-radius: 8px;
            background: #fef2f2;
            color: #991b1b;
            font-family: Arial, sans-serif;
            font-size: 14px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="page">
        <div class="page-content">
            <div id="errorBox" class="error-box">Data print tidak ditemukan.</div>

            <div id="formContent">
                <h1 class="form-title">FORMULIR PENGAJUAN CUTI</h1>

                <table class="form-table data-table">
                    <tr>
                        <th colspan="2">DATA KARYAWAN</th>
                    </tr>
                    <tr>
                        <td class="label-cell"><u>Nama</u></td>
                        <td class="value-cell" id="nama"></td>
                    </tr>
                    <tr>
                        <td class="label-cell"><u>NIK</u></td>
                        <td class="value-cell" id="nik"></td>
                    </tr>
                    <tr>
                        <td class="label-cell"><u>Jabatan</u></td>
                        <td class="value-cell" id="jabatan"></td>
                    </tr>
                    <tr>
                        <td class="label-cell"><u>Departemen</u></td>
                        <td class="value-cell" id="departemen"></td>
                    </tr>
                </table>

                <table class="form-table jenis-table">
                    <tr>
                        <th>JENIS CUTI</th>
                        <th>PERIODE CUTI</th>
                    </tr>
                    <tr>
                        <td class="jenis-cell">
                            <div class="jenis-option">
                                <span>Cuti Tahunan</span>
                                <span class="checkbox" id="chkCutiTahunan"></span>
                            </div>
                            <div class="jenis-option">
                                <span>Cuti Khusus</span>
                                <span class="checkbox" id="chkCutiKhusus"></span>
                            </div>
                        </td>
                        <td class="periode-cell">
                            <div class="field"><span>Juml.hari cuti:</span> <span class="fvalue" id="jumlahHari"></span></div>
                            <div class="field"><span>Tanggal cuti:</span> <span class="fvalue" id="tanggalCuti"></span></div>
                            <div class="field"><span>Tanggal masuk kembali:</span> <span class="fvalue" id="tanggalMasukKembali"></span></div>
                            <div class="field"><span>Sisa cuti:</span> <span class="fvalue" id="sisaCuti"></span></div>
                        </td>
                    </tr>
                    <tr>
                        <td class="label-cell">Pengganti Tugas</td>
                        <td class="value-cell" id="penggantiTugas"></td>
                    </tr>
                </table>

                <div class="tanggal-pengajuan no-print-border">
                    <span id="tanggalPengajuan" class="tanggal-pengajuan-value" aria-label="Tanggal Pengajuan"></span>
                </div>

                <table class="sign-table">
                    <tr>
                        <td>
                            <div class="sign-label">Diajukan oleh,</div>
                            <div class="sign-status approved" id="statusDiajukan">Diajukan</div>
                            <div class="sign-date" id="tanggalDiajukan"></div>
                            <div class="sign-name" id="namaDiajukan"></div>
                        </td>
                        <td>
                            <div class="sign-label">Disetujui oleh,</div>
                            <div class="sign-status pending" id="statusDisetujui">Menunggu</div>
                            <div class="sign-date" id="tanggalDisetujui"></div>
                            <div class="sign-name" id="namaDisetujui"></div>
                        </td>
                        <td>
                            <div class="sign-label">Diketahui oleh,</div>
                            <div class="sign-status pending" id="statusDiketahui">Menunggu</div>
                            <div class="sign-date" id="tanggalDiketahui"></div>
                            <div class="sign-name" id="namaDiketahui"></div>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <div class="action-buttons no-print">
        <button type="button" class="btn btn-print" onclick="window.print()">Print / Save PDF</button>
        <button type="button" class="btn btn-back" onclick="window.close()">Tutup</button>
    </div>

    <script>
        (function () {
            function decodeBase64Unicode(str) {
                try {
                    return decodeURIComponent(escape(atob(str)));
                } catch (e) {
                    return atob(str);
                }
            }

            function parseDateValue(value) {
                if (!value) return null;
                if (typeof value === 'object' && value.date) value = value.date;
                var s = String(value).trim();
                if (!s) return null;

                var m = s.match(/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2})(?::(\d{2}))?)?/);
                if (m) {
                    return new Date(
                        parseInt(m[1], 10),
                        parseInt(m[2], 10) - 1,
                        parseInt(m[3], 10),
                        parseInt(m[4] || '0', 10),
                        parseInt(m[5] || '0', 10),
                        parseInt(m[6] || '0', 10)
                    );
                }

                var d = new Date(s);
                return isNaN(d.getTime()) ? null : d;
            }

            function pad2(n) {
                return String(n).padStart(2, '0');
            }

            function formatDate(value) {
                if (value === null || value === undefined || value === '') return '-';
                var d = parseDateValue(value);
                if (!d) return String(value);
                return pad2(d.getDate()) + '/' + pad2(d.getMonth() + 1) + '/' + d.getFullYear();
            }

            function formatDateTime(value) {
                if (!value) return '';
                var d = parseDateValue(value);
                if (!d) return String(value);
                return pad2(d.getDate()) + '/' + pad2(d.getMonth() + 1) + '/' + d.getFullYear() +
                    ' ' + pad2(d.getHours()) + ':' + pad2(d.getMinutes());
            }

            function formatDateIndonesia(value) {
                if (value === null || value === undefined || value === '') return '';
                var d = parseDateValue(value);
                if (!d) return String(value);
                var bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                return d.getDate() + ' ' + bulan[d.getMonth()] + ' ' + d.getFullYear();
            }

            function setText(id, value) {
                var el = document.getElementById(id);
                if (el) el.textContent = value;
            }

            function setStatus(id, text, cls) {
                var el = document.getElementById(id);
                if (!el) return;
                el.textContent = text;
                el.className = 'sign-status ' + cls;
            }

            function init() {
                var params = new URLSearchParams(window.location.search);
                var encodedData = params.get('data');

                if (!encodedData) {
                    document.getElementById('formContent').style.display = 'none';
                    document.getElementById('errorBox').style.display = 'block';
                    return;
                }

                var data;
                try {
                    data = JSON.parse(decodeBase64Unicode(encodedData));
                } catch (e) {
                    document.getElementById('formContent').style.display = 'none';
                    document.getElementById('errorBox').textContent = 'Data print tidak valid: ' + e.message;
                    document.getElementById('errorBox').style.display = 'block';
                    return;
                }

                setText('nama', data.nama || '-');
                setText('nik', data.nik || '-');
                setText('jabatan', data.jabatan || '-');
                setText('departemen', data.departemen || '-');

                var jenis = String(data.jenis || '');
                document.getElementById('chkCutiTahunan').classList.toggle('checked', jenis === '1100');
                document.getElementById('chkCutiKhusus').classList.toggle('checked', jenis === '1300');

                setText('jumlahHari', (data.jumlahHari === null || data.jumlahHari === undefined || data.jumlahHari === '') ? '-' : String(data.jumlahHari));
                setText('tanggalCuti', formatDate(data.tanggalMulai) + ' s/d ' + formatDate(data.tanggalSelesai));
                setText('tanggalMasukKembali', formatDate(data.tanggalMasukKembali));
                setText('sisaCuti', (data.sisaCuti === null || data.sisaCuti === undefined || data.sisaCuti === '') ? '-' : String(data.sisaCuti));
                setText('penggantiTugas', data.penggantiTugas || '-');

                var tanggalPengajuanEl = document.getElementById('tanggalPengajuan');
                var defaultPengajuan = data.tanggalPengajuan || data.createdAt;
                var tanggalPengajuanText = formatDateIndonesia(defaultPengajuan);
                if (!tanggalPengajuanText) {
                    tanggalPengajuanText = formatDateIndonesia(new Date());
                }
                tanggalPengajuanEl.textContent = tanggalPengajuanText;

                // Diajukan oleh
                setStatus('statusDiajukan', 'Diajukan', 'approved');
                setText('tanggalDiajukan', formatDateTime(data.createdAt || defaultPengajuan));
                setText('namaDiajukan', data.diajukanOleh || data.nama || '');

                // Disetujui oleh (apv1)
                var isApproved1 = String(data.approval1) === '1' || data.approval1 === 1 || data.approval1 === true;
                if (String(data.status) === '0') {
                    setStatus('statusDisetujui', 'Ditolak', 'rejected');
                    setText('tanggalDisetujui', '');
                    setText('namaDisetujui', data.disetujuiOleh || '');
                } else if (isApproved1) {
                    setStatus('statusDisetujui', 'Disetujui', 'approved');
                    setText('tanggalDisetujui', formatDateTime(data.approvalDate));
                    setText('namaDisetujui', data.disetujuiOleh || '');
                } else {
                    setStatus('statusDisetujui', 'Menunggu', 'pending');
                    setText('tanggalDisetujui', '');
                    setText('namaDisetujui', '');
                }

                // Diketahui oleh (approval kedua / Approval2By)
                var isApproved2 = String(data.approval2) === '1' || data.approval2 === 1 || data.approval2 === true;
                if (String(data.status) === '0') {
                    setStatus('statusDiketahui', 'Ditolak', 'rejected');
                    setText('tanggalDiketahui', '');
                    setText('namaDiketahui', data.diketahuiOleh || '');
                } else if (isApproved2) {
                    setStatus('statusDiketahui', 'Disetujui', 'approved');
                    setText('tanggalDiketahui', formatDateTime(data.approval2Date));
                    setText('namaDiketahui', data.diketahuiOleh || '');
                } else {
                    setStatus('statusDiketahui', 'Menunggu', 'pending');
                    setText('tanggalDiketahui', '');
                    setText('namaDiketahui', '');
                }

                // Auto print setelah semua data terisi
                setTimeout(function () {
                    window.print();
                }, 400);
            }

            if (document.readyState === 'complete') {
                init();
            } else {
                window.addEventListener('load', init);
            }
        })();
    </script>
</body>
</html>
