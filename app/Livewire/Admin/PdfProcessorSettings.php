<?php

namespace App\Livewire\Admin;

use App\Models\PdfProcessorConfig;
use Livewire\Component;
use Livewire\WithFileUploads;

class PdfProcessorSettings extends Component
{
    use WithFileUploads;

    public bool $is_active = true;
    public string $expires_at = '';
    public string $blocked_message = '';
    public string $footer_text = '';
    public string $phone = '';
    public string $address = '';
    public string $website = '';
    public int $header_height = 42;
    public int $footer_height = 21;
    public $newLogo;

    public function mount()
    {
        $config = PdfProcessorConfig::getOrCreate();

        $this->is_active = $config->is_active;
        $this->expires_at = $config->expires_at ? $config->expires_at->format('Y-m-d\TH:i') : '';
        $this->blocked_message = $config->blocked_message ?: 'Për të funksionuar ky tool ka nevojë të qëndrojë online dhe ka një kosto minimale për këtë. Ju lutemi kontaktoni administratorin për riaktivizim.';
        $this->footer_text = $config->footer_text ?: '';
        $this->phone = $config->phone ?: '';
        $this->address = $config->address ?: '';
        $this->website = $config->website ?: '';
        $this->header_height = $config->header_height ?? 42;
        $this->footer_height = $config->footer_height ?? 21;
    }

    public function addDays(int $days)
    {
        $config = PdfProcessorConfig::getOrCreate();
        $currentExpiry = ($config->expires_at && $config->expires_at->isFuture()) ? $config->expires_at : now();
        $newExpiry = $currentExpiry->addDays($days);

        $config->update([
            'expires_at' => $newExpiry,
            'is_active' => true,
        ]);

        $this->expires_at = $newExpiry->format('Y-m-d\TH:i');
        $this->is_active = true;

        session()->flash('success', "U shtuan +{$days} ditë aktivizimi me sukses! Skadon më: " . $newExpiry->format('d/m/Y H:i'));
    }

    public function saveSettings()
    {
        $this->validate([
            'blocked_message' => 'required|string',
            'footer_text' => 'nullable|string',
            'header_height' => 'required|integer|min:10|max:100',
            'footer_height' => 'required|integer|min:10|max:100',
            'newLogo' => 'nullable|image|max:5120',
        ]);

        if ($this->newLogo) {
            $this->newLogo->storeAs('', 'logo.png', ['disk' => 'public_root']);
        }

        $config = PdfProcessorConfig::getOrCreate();
        $config->update([
            'is_active' => $this->is_active,
            'expires_at' => $this->expires_at ? $this->expires_at : null,
            'blocked_message' => $this->blocked_message,
            'footer_text' => $this->footer_text,
            'phone' => $this->phone,
            'address' => $this->address,
            'website' => $this->website,
            'header_height' => $this->header_height,
            'footer_height' => $this->footer_height,
        ]);

        session()->flash('success', 'Konfigurimet e PDF Processor u ruajtën me sukses!');
    }

    public function render()
    {
        $config = PdfProcessorConfig::getOrCreate();
        return view('livewire.admin.pdf-processor-settings', [
            'config' => $config,
            'remainingDays' => $config->getRemainingDays(),
            'hasLogo' => file_exists(public_path('logo.png')),
        ]);
    }
}
