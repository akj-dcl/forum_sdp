<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MonitoringExcelExport
{
    protected array $payload;

    public function __construct(array $payload)
    {
        $this->payload = $payload;
    }

    public function buildSpreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        $title = $this->payload['title'] ?? 'Laporan Monitoring';
        $deviceLabel = $this->payload['device_label'] ?? 'Aplikasi';
        $showDouble = (bool) ($this->payload['show_double'] ?? true);
        $includeBapas = (bool) ($this->payload['include_bapas'] ?? false);
        $labels = array_merge([
            'total' => 'Total Login',
            'found' => 'Data Ditemukan',
            'not_found' => 'Data Tidak Ditemukan',
            'double' => 'Double Login',
        ], $this->payload['labels'] ?? []);

        // 1. Sheet Ringkasan
        $summarySheet = $spreadsheet->getActiveSheet();
        $summarySheet->setTitle('Ringkasan');
        $this->buildSummarySheet($summarySheet, $title, $deviceLabel, $labels, $showDouble, $includeBapas);

        // 2. Sheet Performa Kanwil (jika tidak filter spesifik 1 UPT)
        $kanwilRows = $this->payload['kanwil_performance'] ?? [];
        if (!empty($kanwilRows)) {
            $kanwilSheet = $spreadsheet->createSheet();
            $kanwilSheet->setTitle('Performa Kanwil');
            $this->buildKanwilSheet($kanwilSheet, $kanwilRows, $labels, $showDouble);
        }

        // 3. Sheet Performa UPT
        $uptRows = $this->payload['upt_performance'] ?? [];
        $uptSheet = $spreadsheet->createSheet();
        $uptSheet->setTitle('Performa UPT');
        $this->buildUptSheet($uptSheet, $uptRows, $deviceLabel, $labels, $showDouble);

        // 4. Sheet Tren Performa
        $trendRows = $this->payload['trend_data'] ?? [];
        $trendSheet = $spreadsheet->createSheet();
        $trendSheet->setTitle('Tren Performa');
        $this->buildTrendSheet($trendSheet, $trendRows, $labels, $showDouble);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    public function download(string $filename): StreamedResponse
    {
        $spreadsheet = $this->buildSpreadsheet();

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    protected function buildSummarySheet($sheet, string $title, string $deviceLabel, array $labels, bool $showDouble, bool $includeBapas): void
    {
        $filters = $this->payload['filters_display'] ?? [];
        $cards = $this->payload['cards'] ?? [];
        $kioskStats = $this->payload['kiosk_stats'] ?? [];
        $bapasStats = $kioskStats['bapas_stats'] ?? null;

        // Banner title
        $sheet->setCellValue('A1', strtoupper($title));
        $sheet->mergeCells('A1:C1');
        $sheet->getStyle('A1:C1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '3525CD']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $metaRows = [
            ['Kanwil', $filters['kanwil'] ?? 'Semua Kanwil'],
            ['UPT', $filters['upt'] ?? 'Semua UPT'],
            ['Periode Tanggal', ($filters['start_date'] ?? '-') . ' s/d ' . ($filters['end_date'] ?? '-')],
            ['Cakupan UPT', $includeBapas ? 'Termasuk BAPAS (kecuali Rupbasan & Cabang Rutan)' : 'Kecuali BAPAS, Rupbasan & Cabang Rutan'],
            ['Diekspor Pada', now('Asia/Jakarta')->format('d M Y H:i') . ' WIB'],
        ];

        $row = 3;
        foreach ($metaRows as [$label, $val]) {
            $sheet->setCellValue("A{$row}", $label);
            $sheet->setCellValue("B{$row}", $val);
            $sheet->mergeCells("B{$row}:C{$row}");
            $sheet->getStyle("A{$row}")->getFont()->setBold(true);
            $row++;
        }

        // Section: Status Perangkat
        $row++;
        $this->styleSectionHeader($sheet, $row, 'A', 'C', "RINGKASAN STATUS {$deviceLabel}");
        $row++;

        $this->styleTableHeader($sheet, $row, ['Kategori Status', 'Jumlah UPT', 'Keterangan']);
        $row++;

        $totalEligible = (int) ($kioskStats['total_eligible'] ?? $cards['total_upt'] ?? 0);
        $statusRows = [
            [
                "Memiliki {$deviceLabel} Berjalan",
                (int) ($kioskStats['active'] ?? 0),
                $includeBapas && $bapasStats ? "Termasuk {$bapasStats['active']} / {$bapasStats['total']} BAPAS" : '-',
            ],
            [
                "{$deviceLabel} Tidak Berjalan",
                (int) ($kioskStats['inactive'] ?? 0),
                $includeBapas && $bapasStats ? "Termasuk {$bapasStats['inactive']} / {$bapasStats['total']} BAPAS" : '-',
            ],
            [
                "Tidak Memiliki {$deviceLabel}",
                (int) ($kioskStats['no_kiosk'] ?? 0),
                $includeBapas && $bapasStats ? "Termasuk {$bapasStats['no_kiosk']} / {$bapasStats['total']} BAPAS" : '-',
            ],
            [
                'Total UPT Terdaftar',
                $totalEligible,
                $includeBapas && $bapasStats ? "Total BAPAS: {$bapasStats['total']} UPT" : '-',
            ],
        ];

        $startStatusRow = $row;
        foreach ($statusRows as $idx => $sr) {
            $sheet->setCellValue("A{$row}", $sr[0]);
            $sheet->setCellValue("B{$row}", $sr[1]);
            $sheet->setCellValue("C{$row}", $sr[2]);
            $sheet->getStyle("B{$row}")->getNumberFormat()->setFormatCode('#,##0');
            if ($idx === count($statusRows) - 1) {
                $this->styleTotalRow($sheet, $row, 3);
            }
            $row++;
        }
        $this->applyBorders($sheet, "A" . ($startStatusRow - 1) . ":C" . ($row - 1));

        // Section: Ringkasan Aktivitas
        $row++;
        $this->styleSectionHeader($sheet, $row, 'A', 'C', 'RINGKASAN AKTIVITAS');
        $row++;

        $this->styleTableHeader($sheet, $row, ['Metrik', 'Nilai', 'Satuan']);
        $row++;

        $metricRows = [
            [$labels['total'], (int) ($cards['total_login'] ?? 0), 'kali'],
            [$labels['found'], (int) ($cards['data_found'] ?? 0), 'kali'],
            [$labels['not_found'], (int) ($cards['not_found'] ?? 0), 'kali'],
        ];
        if ($showDouble) {
            $metricRows[] = [$labels['double'], (int) ($cards['double_login'] ?? 0), 'kali'];
        }
        $metricRows[] = ['Success Rate', (float) ($cards['success_rate'] ?? 0), '%'];

        $startMetricRow = $row;
        foreach ($metricRows as $mr) {
            $sheet->setCellValue("A{$row}", $mr[0]);
            $sheet->setCellValue("B{$row}", $mr[1]);
            $sheet->setCellValue("C{$row}", $mr[2]);
            if ($mr[2] === '%') {
                $sheet->getStyle("B{$row}")->getNumberFormat()->setFormatCode('0.0"%"');
                $sheet->getStyle("A{$row}:C{$row}")->getFont()->setBold(true);
            } else {
                $sheet->getStyle("B{$row}")->getNumberFormat()->setFormatCode('#,##0');
            }
            $row++;
        }
        $this->applyBorders($sheet, "A" . ($startMetricRow - 1) . ":C" . ($row - 1));

        $sheet->getColumnDimension('A')->setWidth(32);
        $sheet->getColumnDimension('B')->setWidth(20);
        $sheet->getColumnDimension('C')->setWidth(42);
    }

    protected function buildKanwilSheet($sheet, array $kanwilRows, array $labels, bool $showDouble): void
    {
        $headers = ['No', 'Kanwil', 'Total UPT', 'UPT Aktif', $labels['total'], $labels['found'], $labels['not_found']];
        if ($showDouble) {
            $headers[] = $labels['double'];
        }
        $headers[] = 'Success Rate (%)';

        $colCount = count($headers);
        $this->styleTableHeader($sheet, 1, $headers);
        $sheet->freezePane('A2');

        $row = 2;
        $sumUpt = $sumActive = $sumTotal = $sumFound = $sumNotFound = $sumDouble = 0;

        foreach ($kanwilRows as $idx => $k) {
            $totalUpt = (int) ($k['total_upt'] ?? 0);
            $activeUpt = (int) ($k['active_upt'] ?? 0);
            $totalLogin = (int) ($k['total_login'] ?? 0);
            $found = (int) ($k['data_found'] ?? 0);
            $notFound = (int) ($k['not_found'] ?? 0);
            $double = (int) ($k['double_login'] ?? 0);
            $rate = (float) ($k['success_rate'] ?? 0);

            $sumUpt += $totalUpt;
            $sumActive += $activeUpt;
            $sumTotal += $totalLogin;
            $sumFound += $found;
            $sumNotFound += $notFound;
            $sumDouble += $double;

            $values = [$idx + 1, $k['name'] ?? '-', $totalUpt, $activeUpt, $totalLogin, $found, $notFound];
            if ($showDouble) {
                $values[] = $double;
            }
            $values[] = $rate;

            $this->writeRow($sheet, $row, $values);
            if ($idx % 2 === 1) {
                $this->styleZebraRow($sheet, $row, $colCount);
            }
            $this->formatNumberCols($sheet, $row, 3, $colCount - 1);
            $lastCol = Coordinate::stringFromColumnIndex($colCount);
            $sheet->getStyle("{$lastCol}{$row}")->getNumberFormat()->setFormatCode('0.0"%"');
            $row++;
        }

        $totalRate = $sumTotal > 0 ? round(($sumFound / $sumTotal) * 100, 1) : 0;
        $totalValues = ['', 'TOTAL', $sumUpt, $sumActive, $sumTotal, $sumFound, $sumNotFound];
        if ($showDouble) {
            $totalValues[] = $sumDouble;
        }
        $totalValues[] = $totalRate;

        $this->writeRow($sheet, $row, $totalValues);
        $this->styleTotalRow($sheet, $row, $colCount);
        $this->formatNumberCols($sheet, $row, 3, $colCount - 1);
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $sheet->getStyle("{$lastCol}{$row}")->getNumberFormat()->setFormatCode('0.0"%"');

        $this->applyBorders($sheet, "A1:{$lastCol}{$row}");
        $this->autoSizeColumns($sheet, $colCount);
    }

    protected function buildUptSheet($sheet, $uptRows, string $deviceLabel, array $labels, bool $showDouble): void
    {
        $headers = ['No', 'Nama UPT', 'Kanwil', 'Status', $labels['total'], $labels['found'], $labels['not_found']];
        if ($showDouble) {
            $headers[] = $labels['double'];
        }
        $headers[] = 'Success Rate (%)';

        $colCount = count($headers);
        $this->styleTableHeader($sheet, 1, $headers);
        $sheet->freezePane('A2');

        $sorted = collect($uptRows)->sort(function ($a, $b) {
            $diff = ((int) ($b['total_login'] ?? 0)) <=> ((int) ($a['total_login'] ?? 0));
            return $diff !== 0 ? $diff : strcmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
        })->values();

        $row = 2;
        $sumTotal = $sumFound = $sumNotFound = $sumDouble = 0;

        foreach ($sorted as $idx => $u) {
            $statusKey = $u['kiosk_status'] ?? 'no_kiosk';
            $statusText = match ($statusKey) {
                'active' => 'Berjalan',
                'inactive' => 'Tidak Berjalan',
                default => "Tidak Memiliki {$deviceLabel}",
            };

            $totalLogin = (int) ($u['total_login'] ?? 0);
            $found = (int) ($u['data_found'] ?? 0);
            $notFound = (int) ($u['not_found'] ?? 0);
            $double = (int) ($u['double_login'] ?? 0);
            $rate = (float) ($u['success_rate'] ?? 0);

            $sumTotal += $totalLogin;
            $sumFound += $found;
            $sumNotFound += $notFound;
            $sumDouble += $double;

            $values = [$idx + 1, $u['name'] ?? '-', $u['kanwil_name'] ?? '-', $statusText, $totalLogin, $found, $notFound];
            if ($showDouble) {
                $values[] = $double;
            }
            $values[] = $rate;

            $this->writeRow($sheet, $row, $values);
            if ($idx % 2 === 1) {
                $this->styleZebraRow($sheet, $row, $colCount);
            }
            $this->formatNumberCols($sheet, $row, 5, $colCount - 1);
            $lastCol = Coordinate::stringFromColumnIndex($colCount);
            $sheet->getStyle("{$lastCol}{$row}")->getNumberFormat()->setFormatCode('0.0"%"');
            $row++;
        }

        $totalRate = $sumTotal > 0 ? round(($sumFound / $sumTotal) * 100, 1) : 0;
        $totalValues = ['', 'TOTAL', '', '', $sumTotal, $sumFound, $sumNotFound];
        if ($showDouble) {
            $totalValues[] = $sumDouble;
        }
        $totalValues[] = $totalRate;

        $this->writeRow($sheet, $row, $totalValues);
        $this->styleTotalRow($sheet, $row, $colCount);
        $this->formatNumberCols($sheet, $row, 5, $colCount - 1);
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $sheet->getStyle("{$lastCol}{$row}")->getNumberFormat()->setFormatCode('0.0"%"');

        $this->applyBorders($sheet, "A1:{$lastCol}{$row}");
        $this->autoSizeColumns($sheet, $colCount);
    }

    protected function buildTrendSheet($sheet, $trendRows, array $labels, bool $showDouble): void
    {
        $headers = ['No', 'Periode', $labels['found'], $labels['not_found']];
        if ($showDouble) {
            $headers[] = $labels['double'];
        }

        $colCount = count($headers);
        $this->styleTableHeader($sheet, 1, $headers);
        $sheet->freezePane('A2');

        $row = 2;
        $sumFound = $sumNotFound = $sumDouble = 0;

        foreach ($trendRows as $idx => $t) {
            $found = (int) (is_array($t) ? ($t['data_found'] ?? 0) : ($t->data_found ?? 0));
            $notFound = (int) (is_array($t) ? ($t['not_found'] ?? 0) : ($t->not_found ?? 0));
            $double = (int) (is_array($t) ? ($t['double_login'] ?? 0) : ($t->double_login ?? 0));
            $label = is_array($t) ? ($t['label'] ?? '-') : ($t->label ?? '-');

            $sumFound += $found;
            $sumNotFound += $notFound;
            $sumDouble += $double;

            $values = [$idx + 1, $label, $found, $notFound];
            if ($showDouble) {
                $values[] = $double;
            }

            $this->writeRow($sheet, $row, $values);
            if ($idx % 2 === 1) {
                $this->styleZebraRow($sheet, $row, $colCount);
            }
            $this->formatNumberCols($sheet, $row, 3, $colCount);
            $row++;
        }

        $totalValues = ['', 'TOTAL', $sumFound, $sumNotFound];
        if ($showDouble) {
            $totalValues[] = $sumDouble;
        }
        $this->writeRow($sheet, $row, $totalValues);
        $this->styleTotalRow($sheet, $row, $colCount);
        $this->formatNumberCols($sheet, $row, 3, $colCount);

        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $this->applyBorders($sheet, "A1:{$lastCol}{$row}");
        $this->autoSizeColumns($sheet, $colCount);
    }

    protected function writeRow($sheet, int $row, array $values): void
    {
        foreach ($values as $i => $val) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue("{$col}{$row}", $val);
        }
    }

    protected function styleSectionHeader($sheet, int $row, string $startCol, string $endCol, string $text): void
    {
        $sheet->setCellValue("{$startCol}{$row}", $text);
        $sheet->mergeCells("{$startCol}{$row}:{$endCol}{$row}");
        $sheet->getStyle("{$startCol}{$row}:{$endCol}{$row}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '1E293B']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
        ]);
        $sheet->getRowDimension($row)->setRowHeight(22);
    }

    protected function styleTableHeader($sheet, int $row, array $headers): void
    {
        $this->writeRow($sheet, $row, $headers);
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '3525CD']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension($row)->setRowHeight(22);
    }

    protected function styleZebraRow($sheet, int $row, int $colCount): void
    {
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
        ]);
    }

    protected function styleTotalRow($sheet, int $row, int $colCount): void
    {
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EEF2FF']],
        ]);
    }

    protected function formatNumberCols($sheet, int $row, int $fromIdx, int $toIdx): void
    {
        for ($i = $fromIdx; $i <= $toIdx; $i++) {
            $col = Coordinate::stringFromColumnIndex($i);
            $sheet->getStyle("{$col}{$row}")->getNumberFormat()->setFormatCode('#,##0');
        }
    }

    protected function applyBorders($sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
            ],
        ]);
    }

    protected function autoSizeColumns($sheet, int $colCount): void
    {
        for ($i = 1; $i <= $colCount; $i++) {
            $col = Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }
}
