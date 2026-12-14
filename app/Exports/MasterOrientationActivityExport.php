<?php

namespace App\Exports;

use App\Models\Orientation\MasterOrientationActivity;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MasterOrientationActivityExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths
{
    protected $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = MasterOrientationActivity::with('categories');

        if (!empty($this->filters['search'])) {
            $search = $this->filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('activity_name', 'LIKE', "%{$search}%")
                    ->orWhere('code_activity', 'LIKE', "%{$search}%")
                    ->orWhere('description', 'LIKE', "%{$search}%");
            });
        }

        if ($this->filters['status'] !== null && $this->filters['status'] !== '') {
            $query->where('status', $this->filters['status']);
        }

        $query->orderBy('created_at', 'desc');

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Kode Training',
            'Kategori',
            'Nama Training',
            'Deskripsi',
            'Status',
        ];
    }

    public function map($activity): array
    {
        static $no = 0;
        $no++;

        $categoryNames = $activity->categories->pluck('category_name')->implode(', ');
        
        $statusText = $activity->status == 1 ? 'Aktif' : 'Nonaktif';

        return [
            $no,
            $activity->code_activity ?? '-',
            $categoryNames ?: '-',
            $activity->activity_name,
            $activity->description ?? '-',
            $statusText,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Style untuk header
        $sheet->getStyle('A1:F1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'DC2626'] // Red-600
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ]);

        // Auto filter
        $sheet->setAutoFilter('A1:F' . ($sheet->getHighestRow()));

        // Wrap text untuk kolom deskripsi
        $sheet->getStyle('E:E')->getAlignment()->setWrapText(true);

        // Center alignment untuk kolom No, Kode Training, Status
        $sheet->getStyle('A:A')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('B:B')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('F:F')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        return [];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 5,   // No
            'B' => 15,  // Kode Training
            'C' => 25,  // Kategori
            'D' => 30,  // Nama Training
            'E' => 40,  // Deskripsi
            'F' => 12,  // Status
        ];
    }
}