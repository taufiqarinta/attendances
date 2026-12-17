# Perhitungan Sisa Cuti — HRIS Kobin

Dokumen ini menjelaskan alur perhitungan angka cuti, tabel yang terlibat, serta cara cek manual tanpa stored procedure.

---

## 1. Alur Singkat

1. Frontend `resources/views/izin/index.blade.php` → `loadReferenceData()` → GET `get_izin.php?endpoint=absence&nik=...&tahun=...&plant=...`
2. `get_izin.php` → `getSisaCuti()` → `exec spPAValidasiCuti40 '0001', plant, tahun, nik`
3. SP `spPAValidasiCuti40` memanggil `spPAValidasiCuti20` sebanyak 3x (tahun ini, tahun lalu, dua tahun lalu), lalu menjumlahkan sisa + hutang cuti.
4. Hasil `SisaCuti` dikembalikan ke frontend → tampil di UI (`reference_data.sisa_cuti[0].SisaCuti`).

---

## 2. Tabel yang Dipakai (dbHRDprd)

| Tabel | Fungsi |
|---|---|
| `PACuti10` | Master jatah cuti (`JmlCuti`, `JmlCutiBersama`) per comp/tahun |
| `PAPersonalData` | Data karyawan: `MarFrom`, `EEGroup`, `PersonnelStatus`, comp/plant |
| `PAAbsences` | Data cuti dipakai (`AbsenceType='1100'`), status/approval, tanggal |
| `PAAbsencesType` | Master tipe (1100=cuti, 1200=sakit, 1300=cuti khusus) |
| `PAAttendances` | Data attendance (ijin/dinas) |
| `PAAttendancesType` | Master tipe attendance |
| `Plant` | Mode plant (`St10` Online/Offline) |
| `wDispensasiType` | Master tipe dispen |
| `TMCutoffmst` + `TMCutoffdtl` | Periode cutoff |
| `dbTEMP.dbo.tmpCF11` | Temp permanen hasil SP untuk sistem lain |
| `PAOrgAssignment30` | Mutasi karyawan (dipakai fungsi `fcGetTglMasukSblmMutasi`) |

**Fungsi (bukan tabel, tidak ada di repo):**
- `fcGetJumlahCuti(personnelno, tahun)` → `CutiPakai` (hari cuti sudah dipakai)
- `fcGetJumlahCutiKontrak(personnelno)` → data kontrak (`AwalKontrakKe1`, `LamaKontrakKe1`)
- `fcGetTglMasukSblmMutasi(personnelno)` → tanggal masuk sebelum mutasi
- `fcGetMixedSentences` → formatting nama

---

## 3. Rumus Dasar

```
SisaCuti = JmlCuti - JmlCutiBersama - CutiPakai
```

**JmlCuti (jatah)** — tergantung tanggal masuk (`MarFrom`) untuk karyawan tetap (`KRYW`), atau `AwalKontrakKe1` untuk kontrak (`KTRK`):

| Tahun masuk | Jatah |
|---|---|
| Tahun ini | `0` |
| Tahun lalu | `JmlCuti - Month(MarFrom) + 1` (prorata) |
| Sebelumnya | `JmlCuti` (penuh) |

**Hutang cuti** (dari SP 40):
- `SisaCuti` dua tahun lalu negatif → ditambahkan ke `CutiPakai` tahun lalu
- `SisaCuti` tahun lalu negatif → ditambahkan ke `CutiPakai` tahun ini
- Karyawan belum 1 tahun kerja → `JmlCuti = 0, SisaCuti = 0`

---

## 4. Cek Manual Tanpa SP (contoh NIK 20425679, tahun 2026)

Jalankan di SSMS, koneksi `dbHRDprd` (ingat: pakai `set dateformat dmy`).

### 4.1. Identitas karyawan

```sql
SELECT PersonnelNo, Comp, PA AS Plant, MarFrom, EEGroup, PersonnelStatus, Status
FROM PAPersonalData
WHERE PersonnelNo = '20425679' AND Status = 1
```

Catat: `Comp`, `PA`, `EEGroup` (KRYW/KTRK), `MarFrom`.

### 4.2. Jatah cuti tahun ini

```sql
SELECT * FROM PACuti10
WHERE Comp = '<comp_dari_4.1>'
  AND Convert(varchar(4),ValidFrom,112) = '2026'
```

Hasil: `JmlCuti` (jatah), `JmlCutiBersama`.

### 4.3. Cuti sudah dipakai tahun ini

```sql
SELECT ISNULL(SUM(DATEDIFF(day, ValidFrom, EndDate) + 1), 0) AS CutiPakai
FROM PAAbsences
WHERE PersonnelNo = '20425679'
  AND AbsenceType = '1100'
  AND Status = 1
  AND YEAR(ValidFrom) = 2026
```

> ⚠️ Asumsi: `fcGetJumlahCuti` menghitung jumlah hari cuti tipe 1100, status approved, tahun berjalan.
> **Belum tentu persis** — cek definisi fungsi dulu untuk kepastian:
> ```sql
> EXEC sp_helptext 'fcGetJumlahCuti';
> EXEC sp_helptext 'fcGetJumlahCutiKontrak';
> EXEC sp_helptext 'fcGetTglMasukSblmMutasi';
> ```

### 4.4. Hitung jatah sesuai rumus SP 20

Karyawan tetap (`KRYW`). Kalau `KTRK`, ganti `MarFrom` → `AwalKontrakKe1`.

```sql
SELECT
  '<comp>' AS Comp,
  '20425679' AS PersonnelNo,
  '2026' AS Tahun,
  MarFrom,
  CASE
    WHEN YEAR(MarFrom) = 2026 THEN 0
    WHEN YEAR(MarFrom) = 2025 THEN (12 - MONTH(MarFrom) + 1)
    ELSE 12
  END AS JmlCuti,
  0 AS JmlCutiBersama,  -- ambil dari PACuti10 (4.2)
  <CutiPakai_dari_4.3> AS CutiPakai,
  CASE
    WHEN YEAR(MarFrom) = 2026 THEN 0
    WHEN YEAR(MarFrom) = 2025 THEN (12 - MONTH(MarFrom) + 1)
    ELSE 12
  END - 0 - <CutiPakai_dari_4.3> AS SisaCuti
FROM PAPersonalData
WHERE PersonnelNo = '20425679' AND Status = 1
```

Catatan: angka `12` dan `0` = `JmlCuti` / `JmlCutiBersama` dari query 4.2. Ganti `2025` = tahun sebelum tahun yang dicek.

### 4.5. Termasuk hutang cuti (persis SP 40)

- Ulangi query 4.1–4.4 untuk tahun `2025` dan `2024`.
- Kalau `SisaCuti` tahun 2025 negatif → hutang ditambahkan ke `CutiPakai` 2026:

```
SisaCuti 2026 final = SisaCuti 2026 - abs(SisaCuti 2025)   -- hanya jika SisaCuti 2025 negatif
```

---

## 5. Cek Data Mentah Cuti Karyawan

```sql
SELECT PersonnelNo, Tipe='Cuti', Start=ValidFrom, Finish=EndDate,
       Day=datediff(day, validfrom, enddate)+1, Status, Approval, Approval2, *
FROM PAAbsences
WHERE PersonnelNo = '20425679'
  AND AbsenceType = '1100'
  AND YEAR(ValidFrom) >= 2025
ORDER BY ValidFrom
```

---

## 6. File Terkait di Repo

| File | Keterangan |
|---|---|
| `get_izin.php` | API PHP, panggil SP 40 |
| `spPAValidasiCuti40.php` | Salinan SP 40 (tahun ini + hutang tahun lalu/2 tahun lalu) |
| `spPAValidasiCuti20.php` | Salinan SP 20 (hitung sisa per tahun) |
| `resources/views/izin/index.blade.php` | Frontend penampil sisa cuti |
| `app/Helpers/ApiHelper.php` | Pembangun URL API |
| `config/attendance.php` | Konfigurasi base URL API |
