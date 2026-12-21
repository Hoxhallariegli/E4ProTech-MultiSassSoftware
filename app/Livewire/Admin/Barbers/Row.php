<?php

namespace App\Livewire\Admin\Barbers;

use App\Models\Barber;
use Livewire\Component;

class Row extends Component
{
    public Barber $item;
    public bool $wa_connected = false;

    public function mount()
    {
        try {
            $barberId = $this->item->id;
            $gatewayUrl = config('services.whatsapp.gateway_url', 'https://maroon-dove-866256.hostingersite.com/api/whatsapp/send');
            $baseUrl = str_replace('/send', '', $gatewayUrl);

            $res = \Illuminate\Support\Facades\Http::withHeaders([
                'X-API-KEY' => config('services.whatsapp.secret', 'E4ProTech_Secret_Key_2026_Secure')
            ])->timeout(2.5)->get("{$baseUrl}/status?session_key=barber_{$barberId}");

            if ($res->successful()) {
                $this->wa_connected = (bool) $res->json('connected');
            }
        } catch (\Throwable $e) {
            $this->wa_connected = false;
        }
    }

    public function render()
    {
        return view('livewire.admin.barbers.row');
    }
}
