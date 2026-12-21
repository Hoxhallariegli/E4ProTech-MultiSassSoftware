<?php

namespace App\Livewire;

use App\Models\PdfHistory;
use App\Models\PdfProcessorConfig;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use setasign\Fpdi\Fpdi;

#[Layout('components.layouts.pdf-tool')]
class PdfProcessor extends Component
{
    use WithFileUploads;

    public $pdfs = [];
    public $downloadUrls = [];

    public bool $isBlocked = false;
    public string $blockedMessage = '';

    public function mount()
    {
        $this->checkStatus();
    }

    public function checkStatus()
    {
        $config = PdfProcessorConfig::getOrCreate();

        if (!$config->isValidAndActive()) {
            $this->isBlocked = true;
            $this->blockedMessage = $config->blocked_message ?: 'Për të funksionuar ky tool ka nevojë të qëndrojë online dhe ka një kosto minimale për këtë. Ju lutemi kontaktoni administratorin për riaktivizim.';
        } else {
            $this->isBlocked = false;
            $this->blockedMessage = '';
        }
    }

    public function updatedPdfs()
    {
        $this->processPdfs();
    }

    public function processPdfs()
    {
        $config = PdfProcessorConfig::getOrCreate();

        if (!$config->isValidAndActive()) {
            $this->isBlocked = true;
            $this->blockedMessage = $config->blocked_message ?: 'Për të funksionuar ky tool ka nevojë të qëndrojë online dhe ka një kosto minimale për këtë. Ju lutemi kontaktoni administratorin për riaktivizim.';
            $this->addError('pdfs', $this->blockedMessage);
            return;
        }

        $this->validate([
            'pdfs.*' => 'required|mimes:pdf|max:20480',
        ]);

        $this->downloadUrls = [];

        foreach ($this->pdfs as $uploadedPdf) {
            $originalName = $uploadedPdf->getClientOriginalName();

            try {
                $uploadedPdfPath = $uploadedPdf->getRealPath();
                if (!$uploadedPdfPath || !file_exists($uploadedPdfPath)) {
                    throw new \RuntimeException("Skedari nuk u gjet ose dështoi ngarkimi i përkohshëm.");
                }

                $pdf = new Fpdi();

                $pdf->SetAutoPageBreak(false);
                $pageCount = $pdf->setSourceFile($uploadedPdfPath);

                if ($pageCount < 1) {
                    throw new \RuntimeException("Skedari PDF është bosh ose i dëmtuar.");
                }

                $headerHeight = $config->header_height ?? 42;
                $footerHeight = $config->footer_height ?? 21;
                $padding = 1;

                for ($i = 1; $i <= $pageCount; $i++) {
                    $tplId = $pdf->importPage($i);
                    $size = $pdf->getTemplateSize($tplId);

                    $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                    $pdf->useTemplate($tplId, 0, 0, $size['width'], $size['height']);

                    $pdf->SetFillColor(255, 255, 255);
                    $pdf->Rect(0, 0, $size['width'], $headerHeight, 'F');
                    $pdf->Rect(0, $size['height'] - $footerHeight, $size['width'], $footerHeight, 'F');

                    $logoPath = public_path('logo.png');
                    if (file_exists($logoPath)) {
                        $pdf->Image($logoPath, $padding, 2, $size['width'] - ($padding * 2), $headerHeight - 4);
                    }

                    $footerText = $config->footer_text ?: "Address: Rruga Gjeneral Nikols, Building II, Tirane 1001 | Phone: 069 702 0031 | Web: http://www.athensmedica.al";
                    $pdf->SetFont('Arial', '', 9);
                    $pdf->SetXY($padding, $size['height'] - $footerHeight + 2);
                    $pdf->MultiCell($size['width'] - ($padding * 4), 4, $footerText, 0, 'C');
                }

                $pdf->SetAutoPageBreak(true, 10);
                $outputPath = tempnam(sys_get_temp_dir(), 'pdf_') . '.pdf';
                $pdf->Output($outputPath, 'F');

                $this->downloadUrls[] = [
                    'name' => pathinfo($originalName, PATHINFO_FILENAME) . '_processed.pdf',
                    'url' => url('/pdf-temp-download?file=' . urlencode($outputPath))
                ];

                PdfHistory::create([
                    'filename' => $originalName,
                    'pages' => $pageCount,
                    'user_ip' => request()->ip(),
                    'session_id' => session()->getId(),
                ]);

            } catch (\Throwable $e) {
                Log::error("Gabim gjatë procesimit të PDF ($originalName): " . $e->getMessage());
                $this->addError('pdfs', "Gabim me skedarin '{$originalName}': Skedari mund të jetë me fjalëkalim, i mbrojtur ose i dëmtuar.");
            }
        }
    }

    public function render()
    {
        return view('livewire.pdf-processor');
    }
}
