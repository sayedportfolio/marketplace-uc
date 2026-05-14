<?php

namespace App\Exports;

use App\Models\Pincode;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PincodeCoverageExport implements FromCollection, WithHeadings, WithMapping, WithTitle, WithStyles
{
    protected $includeWithProviders;
    protected $includeWithoutProviders;

    public function __construct($includeWithProviders = true, $includeWithoutProviders = true)
    {
        $this->includeWithProviders = $includeWithProviders;
        $this->includeWithoutProviders = $includeWithoutProviders;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        $query = Pincode::query()->withCount('providers');

        if ($this->includeWithProviders && !$this->includeWithoutProviders) {
            $query->has('providers');
        } elseif (!$this->includeWithProviders && $this->includeWithoutProviders) {
            $query->doesntHave('providers');
        }

        return $query->get();
    }

    /**
     * @return array
     */
    public function headings(): array
    {
        return [
            'Pincode',
            'Area Name',
            'City',
            'District',
            'State',
            'Status',
            'Provider Count',
            'Coverage Status',
        ];
    }

    /**
     * @param mixed $pincode
     * @return array
     */
    public function map($pincode): array
    {
        return [
            $pincode->pincode,
            $pincode->area_name,
            $pincode->city,
            $pincode->district,
            $pincode->state,
            $pincode->is_active ? 'Active' : 'Inactive',
            $pincode->providers_count,
            $pincode->providers_count > 0 ? 'Covered' : 'Not Covered',
        ];
    }

    /**
     * @return string
     */
    public function title(): string
    {
        return 'Pincode Coverage Report';
    }

    /**
     * @param Worksheet $sheet
     * @return array
     */
    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
