<?php

namespace App\Livewire\Admin\Barbers;

use App\Models\Barber;
use App\Domain\Barber\DTOs\BarberDTO;
use App\Domain\Barber\Actions\UpdateBarberAction;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Title;
use Livewire\Attributes\On;
use Livewire\WithFileUploads;

#[Title('Edit Barber')]
class Edit extends Component
{
    use WithPagination, WithFileUploads;

    public Barber $item;
    public $barber_shop_id = '';
    public $user_id = '';
    public $name = '';
    public $phone = '';
    public $photo = '';
    public $bio = '';
    public $active = false;
    public $whatsapp_enabled = true;

    // WhatsApp Gateway Properties per Barber
    public bool $wa_connected = false;
    public ?string $wa_qr = null;
    public ?string $wa_phone = null;

    #[On('barber-shop-created')]
    public function refreshBarberShops($id) { $this->barber_shop_id = $id; $this->updatedBarberShopId($id); }

    #[On('user-created')]
    public function refreshUsers($id) { $this->user_id = $id; $this->updatedUserId($id); }

    public function updatedBarberShopId($value)
    {
        if (!$value) return;
        $related = \App\Models\BarberShop::find($value);
        if (!$related) return;
        if (isset($related->user_id)) { $this->user_id = $related->user_id; }
    }

    public function updatedUserId($value)
    {
        if (!$value) return;
        $related = \App\Models\User::find($value);
        if (!$related) return;
        if (isset($related->barber_shop_id)) { $this->barber_shop_id = $related->barber_shop_id; }
    }

    protected function getbarberShopsList() {
        $query = \App\Models\BarberShop::query();
        if (method_exists(\App\Models\BarberShop::class, 'scopeForActiveShop')) { $query->forActiveShop(); }
        return $query->pluck('name', 'id')->toArray();
    }

    protected function getusersList() {
        $query = \App\Models\User::query();
        if (method_exists(\App\Models\User::class, 'scopeForActiveShop')) { $query->forActiveShop(); }
        return $query->pluck('name', 'id')->toArray();
    }

    public function checkWhatsAppStatus()
    {
        try {
            $barberId = $this->item->id;
            $gatewayUrl = config('services.whatsapp.gateway_url', 'https://maroon-dove-866256.hostingersite.com/api/whatsapp/send');
            $baseUrl = str_replace('/send', '', $gatewayUrl);

            $res = \Illuminate\Support\Facades\Http::withHeaders([
                'X-API-KEY' => config('services.whatsapp.secret', 'E4ProTech_Secret_Key_2026_Secure')
            ])->timeout(10)->get("{$baseUrl}/status?session_key=barber_{$barberId}");

            if ($res->successful()) {
                $this->wa_connected = (bool) $res->json('connected');
                $this->wa_phone = $res->json('phone');
                if ($this->wa_connected) {
                    $this->wa_qr = null;
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('WhatsApp barber status check failed: ' . $e->getMessage(), [
                'barber_id' => $this->item->id ?? null,
            ]);
            $this->wa_connected = false;
        }
    }

    public function generateWhatsAppQr()
    {
        try {
            $barberId = $this->item->id;
            $gatewayUrl = config('services.whatsapp.gateway_url', 'https://maroon-dove-866256.hostingersite.com/api/whatsapp/send');
            $baseUrl = str_replace('/send', '', $gatewayUrl);
            $gatewayError = null;

            // Tentativa e parë ka timeout 20s (përballon edhe zgjimin e Render), e dyta 12s
            foreach ([20, 12] as $timeout) {
                $res = \Illuminate\Support\Facades\Http::withHeaders([
                    'X-API-KEY' => config('services.whatsapp.secret', 'E4ProTech_Secret_Key_2026_Secure')
                ])->timeout($timeout)->get("{$baseUrl}/qr?session_key=barber_{$barberId}");

                if ($res->successful()) {
                    $this->wa_connected = (bool) $res->json('connected');
                    $this->wa_qr = $res->json('qr');
                    $gatewayError = $res->json('error');
                    if ($this->wa_connected || $this->wa_qr || $gatewayError) {
                        break;
                    }
                } else {
                    \Illuminate\Support\Facades\Log::warning('WhatsApp barber QR non-200 response', [
                        'barber_id' => $barberId,
                        'status' => $res->status(),
                        'body' => substr($res->body(), 0, 300),
                    ]);
                }
                sleep(1);
            }

            if ($this->wa_connected) {
                $this->dispatch('toast', message: 'WhatsApp i këtij berberi është tashmë i lidhur!', type: 'success');
            } elseif ($this->wa_qr) {
                $this->dispatch('toast', message: 'QR Code u gjenerua! Skanojeni me WhatsApp-in e berberit.', type: 'success');
            } elseif ($gatewayError) {
                \Illuminate\Support\Facades\Log::error('WhatsApp Gateway barber QR error: ' . $gatewayError, ['barber_id' => $barberId]);
                $this->dispatch('toast', message: 'WhatsApp Gateway gabim: ' . $gatewayError, type: 'error');
            } else {
                $this->dispatch('toast', message: 'Duke inicializuar QR Code-in... Klikoni përsëri pas disa sekondash.', type: 'info');
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('WhatsApp barber QR generation exception: ' . $e->getMessage(), [
                'barber_id' => $this->item->id ?? null,
                'url' => $baseUrl ?? null,
            ]);
            $this->dispatch('toast', message: 'WhatsApp Gateway nuk i përgjigjet në Cloud.', type: 'error');
        }
    }

    public function mount(Barber $barber) {
        $this->item = $barber;
        $this->fill($barber->toArray());
        $this->whatsapp_enabled = (bool) ($barber->whatsapp_enabled ?? true);

        $this->checkWhatsAppStatus();
    }

    public function render() {
        abort_if_cannot('edit_barbers');
        return view('livewire.admin.barbers.edit', [
            'barberShops' => $this->getbarberShopsList(),
            'users' => $this->getusersList(),
        ])->layout('components.layouts.app');
    }

    public function update(UpdateBarberAction $action) {
        $this->validate();
        if ($this->photo && !is_string($this->photo)) {
            $this->photo = app(\App\Services\ImageUploadService::class)->upload($this->photo, 'uploads/barbers');
        }

        $dto = BarberDTO::fromArray([
            'barber_shop_id' => $this->barber_shop_id,
            'user_id' => $this->user_id,
            'name' => $this->name,
            'phone' => $this->phone,
            'photo' => $this->photo,
            'bio' => $this->bio,
            'active' => $this->active,
        ]);

        $action->execute($this->item, $dto);

        $this->item->update([
            'whatsapp_enabled' => (bool) $this->whatsapp_enabled,
        ]);

        session()->flash('success', __('barbers.updated'));
        return to_route('admin.barbers.index');
    }

    protected function rules(): array {
        $rules = Barber::rules($this->item->id);
        if ($this->photo instanceof \Illuminate\Http\UploadedFile) {
            $rules['photo'] = ['nullable', 'image', 'max:10240'];
        } elseif (is_string($this->photo) && $this->photo !== '') {
            $rules['photo'] = ['nullable', 'string', 'max:255'];
        } else {
            $rules['photo'] = ['nullable'];
        }
        return $rules;
    }
}
