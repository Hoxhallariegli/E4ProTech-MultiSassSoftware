<?php

namespace App\Livewire\Admin;

use App\Models\PdfProcessorSubscription;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

class PdfSubscriptions extends Component
{
    use WithPagination;

    public $name = '';
    public $email = '';
    public $generatedKey = '';

    public function generateSubscription()
    {
        $this->validate([
            'email' => 'nullable|email',
            'name' => 'nullable|string|max:255',
        ]);

        $key = 'PDF-' . date('Y') . '-' . strtoupper(Str::random(10));

        $sub = PdfProcessorSubscription::create([
            'name' => $this->name,
            'email' => $this->email,
            'license_key' => $key,
            'expires_at' => now()->addYear(),
            'is_active' => true,
        ]);

        $this->generatedKey = $sub->license_key;
        $this->name = '';
        $this->email = '';

        session()->flash('success', "Abonimi i ri u gjenerua me sukses! Çelësi: {$sub->license_key}");
    }

    public function toggleStatus($id)
    {
        $sub = PdfProcessorSubscription::findOrFail($id);
        $sub->update(['is_active' => !$sub->is_active]);
    }

    public function deleteSubscription($id)
    {
        PdfProcessorSubscription::findOrFail($id)->delete();
        session()->flash('success', 'Abonimi u fshi me sukses.');
    }

    public function render()
    {
        return view('livewire.admin.pdf-subscriptions', [
            'subscriptions' => PdfProcessorSubscription::latest()->paginate(15),
        ]);
    }
}
