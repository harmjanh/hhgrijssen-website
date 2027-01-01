<?php

namespace App\Exports;

use App\Models\Service;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ServicesExport implements FromCollection, WithHeadings, WithMapping, WithColumnWidths, WithStyles
{
    protected $dateFrom;
    protected $dateUntil;

    public function __construct($dateFrom, $dateUntil)
    {
        $this->dateFrom = $dateFrom;
        $this->dateUntil = $dateUntil;
    }

    public function collection(): Enumerable
    {
        $dateFrom = $this->dateFrom;
        $dateUntil = $this->dateUntil;

        $query = Service::churchServices()
            ->with('agendaItem')
            ->whereHas('agendaItem', function ($q) use ($dateFrom, $dateUntil) {
                if ($dateFrom && $dateUntil) {
                    // Services that overlap with the date range
                    $q->whereDate('start_date', '<=', $dateUntil)
                      ->whereDate('end_date', '>=', $dateFrom);
                } elseif ($dateFrom) {
                    // Services that start or end on/after this date
                    $q->where(function ($subQuery) use ($dateFrom) {
                        $subQuery->whereDate('start_date', '>=', $dateFrom)
                                 ->orWhereDate('end_date', '>=', $dateFrom);
                    });
                } elseif ($dateUntil) {
                    // Services that start or end on/before this date
                    $q->where(function ($subQuery) use ($dateUntil) {
                        $subQuery->whereDate('start_date', '<=', $dateUntil)
                                 ->orWhereDate('end_date', '<=', $dateUntil);
                    });
                }
            })
            ->join('agenda_items', 'services.agenda_item_id', '=', 'agenda_items.id')
            ->select('services.*')
            ->orderBy('agenda_items.start_date', 'asc')
            ->get();

        // Empty row between two months
        return $query
            ->groupBy(fn ($service) => $service->agendaItem->start_date->format('Y-m'))
            ->flatMap(fn ($services, $month) => $month === $query->first()->agendaItem->start_date->format('Y-m')
                ? $services->all()
                : [null, ...$services->all()])
            ->values();
    }

    public function headings(): array
    {
        return [
            'Bijzonderheid',
            'Datum',
            'Aanvangstijd',
        ];
    }

    public function map($service): array
    {
        if ($service === null) {
            return [null, null, null];
        }

        $startDate = $service->agendaItem?->start_date;

        return [
            $this->particularity((string) $service->agendaItem?->title),
            $startDate ? $startDate->format('d-m-Y') : '',
            $startDate ? $startDate->format('H:i') : '',
        ];
    }

    /**
     * What makes the service special, or an empty string for a regular service.
     *
     * Titles look like "ds. W. Kos - Heilige Doop", "ds. W. Kos", "Heilige Doop" or
     * "Huwelijksdienst - Jansen - Pietersen". Only the name of the pastor is left out.
     */
    private function particularity(string $title): string
    {
        $title = trim($title);

        if (preg_match('/^(ds|dr|drs|prof|kand|kandidaat|eerw|eerwaarde|evangelist|stud|dhr|nog niet bekend|onbekend|no title)\b/i', $title)) {
            $title = preg_match('/\s-\s+(.+)$|\(([^)]+)\)$/U', $title, $matches) ? trim(end($matches)) : '';
        }

        return strcasecmp($title, 'Reguliere dienst') === 0 ? '' : ucfirst($title);
    }

    public function columnWidths(): array
    {
        return [
            'A' => 45, // Bijzonderheid
            'B' => 15, // Datum
            'C' => 15, // Aanvangstijd
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [
            1 => ['font' => ['bold' => true]], // Header row
        ];
    }
}
