<?php
session_start();
require __DIR__ . '/vendor/autoload.php';
include 'config/config.php';

if (!isset($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use Dompdf\Dompdf;
use Dompdf\Options;

$format = strtolower($_GET['format'] ?? '');

if (!in_array($format, ['excel', 'xlsx', 'word', 'docx', 'pdf'], true)) {
    http_response_code(400);
    echo 'Format tidak valid. Gunakan format=excel, word, atau pdf.';
    exit;
}

// ambil data transaksi
$result = mysqli_query($conn, 'SELECT * FROM transaksi ORDER BY id DESC');
$rows = [];
while ($d = mysqli_fetch_assoc($result)) {
    $rows[] = $d;
}

$filenameBase = 'transaksi_laundry_' . date('Y-m-d');

// --- EXCEL ---
if ($format === 'excel' || $format === 'xlsx') {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    $headers = ['No', 'Nama Pelanggan', 'Layanan', 'Berat (Kg)', 'Total', 'Status'];
    $sheet->fromArray($headers, null, 'A1');

    $r = 2;
    $no = 1;
    foreach ($rows as $row) {
        $total = (int)$row['total'];
        $sheet->setCellValue('A' . $r, $no++);
        $sheet->setCellValue('B' . $r, $row['nama_pelanggan']);
        $sheet->setCellValue('C' . $r, $row['layanan']);
        $sheet->setCellValue('D' . $r, (float)$row['berat']);
        $sheet->setCellValue('E' . $r, $total);
        $sheet->setCellValue('F' . $r, $row['status'] ?: 'Baru');
        $r++;
    }

    // header style bold
    $sheet->getStyle('A1:F1')->getFont()->setBold(true);

    // Auto-size columns for better visibility
    foreach (range('A', 'F') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    $writer = new Xlsx($spreadsheet);

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filenameBase . '.xlsx"');
    header('Cache-Control: max-age=0');

    $writer->save('php://output');
    exit;
}

// --- WORD ---
if ($format === 'word' || $format === 'docx') {
    $phpWord = new PhpWord();
    $section = $phpWord->addSection();

    // Judul
    $section->addText('Laporan Transaksi Laundry', ['size' => 16, 'bold' => true], ['alignment' => 'center']);
    $section->addText('Tanggal Ekspor: ' . date('d-m-Y'), ['italic' => true], ['alignment' => 'center']);
    $section->addTextBreak(1);

    // Tabel
    $table = $section->addTable(['borderSize' => 6, 'borderColor' => '999999', 'cellMargin' => 80]);

    // Header Tabel
    $headerRow = $table->addRow();
    $headerCells = ['No', 'Nama Pelanggan', 'Layanan', 'Berat (Kg)', 'Total', 'Status'];
    foreach ($headerCells as $text) {
        $headerRow->addCell(2000)->addText($text, ['bold' => true]);
    }

    // Data Tabel
    $noW = 1;
    foreach ($rows as $row) {
        $total = (int)$row['total'];
        $r = $table->addRow();
        $r->addCell(800)->addText((string)$noW++);
        $r->addCell(2500)->addText((string)$row['nama_pelanggan']);
        $r->addCell(2000)->addText((string)$row['layanan']);
        $r->addCell(1200)->addText((string)$row['berat'] . ' Kg');
        $r->addCell(1800)->addText('Rp ' . number_format($total, 0, ',', '.'));
        $r->addCell(1700)->addText((string)($row['status'] ?: 'Baru'));
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="' . $filenameBase . '.docx"');
    header('Cache-Control: max-age=0');

    $writer = IOFactory::createWriter($phpWord, 'Word2007');
    $writer->save('php://output');
    exit;
}

// --- PDF ---
if ($format === 'pdf') {
    $html = '
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; font-size: 11px; color: #333; }
            h2 { text-align: center; margin-bottom: 5px; color: #1e2a3a; }
            .subtitle { text-align: center; margin-bottom: 20px; font-style: italic; color: #666; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f8fafc; font-weight: bold; color: #0f172a; }
            tr:nth-child(even) { background-color: #fafafa; }
            .total-cell { font-weight: bold; }
            .badge {
                display: inline-block;
                padding: 3px 7px;
                border-radius: 10px;
                font-weight: bold;
                font-size: 9px;
                text-transform: uppercase;
            }
            .badge-baru { background-color: #e2e8f0; color: #475569; }
            .badge-proses { background-color: #fef3c7; color: #b45309; }
            .badge-selesai { background-color: #dcfce7; color: #15803d; }
            .badge-diambil { background-color: #e0e7ff; color: #4338ca; }
        </style>
    </head>
    <body>
        <h2>Laporan Transaksi Laundry</h2>
        <div class="subtitle">Tanggal Ekspor: ' . date('d-m-Y') . '</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 6%;">No</th>
                    <th>Nama Pelanggan</th>
                    <th>Layanan</th>
                    <th style="width: 12%;">Berat</th>
                    <th>Total</th>
                    <th style="width: 15%;">Status</th>
                </tr>
            </thead>
            <tbody>';
    
    $noP = 1;
    $grandTotal = 0;
    foreach ($rows as $row) {
        $total = (int)$row['total'];
        $grandTotal += $total;
        
        $status = $row['status'] ?: 'Baru';
        $status_class = 'badge-baru';
        if ($status == 'Proses') $status_class = 'badge-proses';
        else if ($status == 'Selesai') $status_class = 'badge-selesai';
        else if ($status == 'Diambil') $status_class = 'badge-diambil';

        $html .= '
                <tr>
                    <td>' . $noP++ . '</td>
                    <td>' . htmlspecialchars($row['nama_pelanggan']) . '</td>
                    <td>' . htmlspecialchars($row['layanan']) . '</td>
                    <td>' . htmlspecialchars($row['berat']) . ' Kg</td>
                    <td>Rp ' . number_format($total, 0, ',', '.') . '</td>
                    <td><span class="badge ' . $status_class . '">' . htmlspecialchars($status) . '</span></td>
                </tr>';
    }

    $html .= '
                <tr>
                    <td colspan="4" style="text-align: right; font-weight: bold;">Grand Total:</td>
                    <td colspan="2" class="total-cell">Rp ' . number_format($grandTotal, 0, ',', '.') . '</td>
                </tr>';

    $html .= '
            </tbody>
        </table>
    </body>
    </html>';

    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filenameBase . '.pdf"');
    header('Cache-Control: max-age=0');
    
    echo $dompdf->output();
    exit;
}
