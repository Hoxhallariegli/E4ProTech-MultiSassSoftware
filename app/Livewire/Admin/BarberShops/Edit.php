<?php

namespace App\Livewire\Admin\BarberShops;

use App\Models\BarberShop;
use App\Domain\BarberShop\DTOs\BarberShopDTO;
use App\Domain\BarberShop\Actions\UpdateBarberShopAction;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Title;
use Livewire\Attributes\On;
use Livewire\WithFileUploads;

#[Title('Edit BarberShop')]
class Edit extends Component
{
    use WithPagination, WithFileUploads;

    public BarberShop $item;
    public $owner_id = '';
    public $name = '';
    public $app_name = '';
    public $slug = '';
    public $logo = '';
    public $banner = '';
    public $primary_color = '';
    public $secondary_color = '';
    public $trial_ends_at = '';
    public $expires_at = '';
    public $active = false;
    public $sms_enabled = false;
    public $whatsapp_enabled = true;
    public $reminder_hours_before = '2';
    public $timezone = '';
    public $max_no_show_before_block = '';
    public $min_service_time = '';
    public $business_type = 'barbershop';
    public $staff_label = '';
    public $staff_label_plural = '';
    public $shop_label = '';
    public $service_label = '';
    public $currency = 'Lekë';

    // WhatsApp Gateway Properties per Shop
    public bool $wa_connected = false;
    public ?string $wa_qr = null;
    public ?string $wa_phone = null;

    #[On('user-created')]
    public function refreshOwners($id) { $this->owner_id = $id; $this->updatedOwnerId($id); }

    public function updatedOwnerId($value)
    {
        if (!$value) return;
        $related = \App\Models\User::find($value);
        if (!$related) return;
    }

    protected function getownersList() {
        $query = \App\Models\User::query();
        if (method_exists(\App\Models\User::class, 'scopeForActiveShop')) { $query->forActiveShop(); }
        return $query->pluck('name', 'id')->toArray();
    }

    public function checkWhatsAppStatus()
    {
        try {
            $shopId = $this->item->id;
            $gatewayUrl = config('services.whatsapp.gateway_url', 'https://maroon-dove-866256.hostingersite.com/api/whatsapp/send');
            $baseUrl = str_replace('/send', '', $gatewayUrl);

            $res = \Illuminate\Support\Facades\Http::withHeaders([
                'X-API-KEY' => config('services.whatsapp.secret', 'E4ProTech_Secret_Key_2026_Secure')
            ])->timeout(10)->get("{$baseUrl}/status?session_key=shop_{$shopId}");

            if ($res->successful()) {
                $this->wa_connected = (bool) $res->json('connected');
                $this->wa_phone = $res->json('phone');
                if ($this->wa_connected) {
                    $this->wa_qr = null;
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('WhatsApp status check failed: ' . $e->getMessage(), [
                'shop_id' => $this->item->id ?? null,
            ]);
            $this->wa_connected = false;
        }
    }

    public function generateWhatsAppQr()
    {
        try {
            $shopId = $this->item->id;
            $gatewayUrl = config('services.whatsapp.gateway_url', 'https://maroon-dove-866256.hostingersite.com/api/whatsapp/send');
            $baseUrl = str_replace('/send', '', $gatewayUrl);
            $gatewayError = null;

            // Tentativa e parë ka timeout 20s (përballon edhe zgjimin e Render), e dyta 12s
            foreach ([20, 12] as $timeout) {
                $res = \Illuminate\Support\Facades\Http::withHeaders([
                    'X-API-KEY' => config('services.whatsapp.secret', 'E4ProTech_Secret_Key_2026_Secure')
                ])->timeout($timeout)->get("{$baseUrl}/qr?session_key=shop_{$shopId}");

                if ($res->successful()) {
                    $this->wa_connected = (bool) $res->json('connected');
                    $this->wa_qr = $res->json('qr');
                    $gatewayError = $res->json('error');
                    if ($this->wa_connected || $this->wa_qr || $gatewayError) {
                        break;
                    }
                } else {
                    \Illuminate\Support\Facades\Log::warning('WhatsApp QR non-200 response', [
                        'shop_id' => $shopId,
                        'status' => $res->status(),
                        'body' => substr($res->body(), 0, 300),
                    ]);
                }
                sleep(1);
            }

            if ($this->wa_connected) {
                $this->dispatch('toast', message: 'WhatsApp është tashmë i lidhur!', type: 'success');
            } elseif ($this->wa_qr) {
                $this->dispatch('toast', message: 'QR Code u gjenerua me sukses! Skanojeni me telefon.', type: 'success');
            } elseif ($gatewayError) {
                \Illuminate\Support\Facades\Log::error('WhatsApp Gateway QR error: ' . $gatewayError, ['shop_id' => $shopId]);
                $this->dispatch('toast', message: 'WhatsApp Gateway gabim: ' . $gatewayError, type: 'error');
            } else {
                $this->dispatch('toast', message: 'Duke inicializuar QR Code-in... Klikoni përsëri pas disa sekondash.', type: 'info');
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('WhatsApp QR generation exception: ' . $e->getMessage(), [
                'shop_id' => $this->item->id ?? null,
                'url' => $baseUrl ?? null,
            ]);
            $this->dispatch('toast', message: 'WhatsApp Gateway nuk i përgjigjet në Cloud.', type: 'error');
        }
    }

    public function mount(?BarberShop $barberShop = null) {
        if (!$barberShop || !$barberShop->id) {
            $barberShop = auth()->user()?->barberShop;
            if (!$barberShop) {
                $barberShop = BarberShop::first();
            }
        }

        if (auth()->check() && !auth()->user()->is_global_admin) {
            $user = auth()->user();
            $userShopIdsFromRoles = \Illuminate\Support\Facades\DB::table('model_has_roles')
                ->where('model_id', $user->id)
                ->where('barber_shop_id', '>', 0)
                ->pluck('barber_shop_id')
                ->toArray();

            $isAllowed = ($barberShop->owner_id == $user->id)
                || ($barberShop->id == $user->barber_shop_id)
                || in_array($barberShop->id, $userShopIdsFromRoles)
                || $barberShop->users()->where('users.id', $user->id)->exists();

            abort_if(!$isAllowed, 403);
        }

        $this->item = $barberShop;
        $this->fill($barberShop->toArray());
        $this->trial_ends_at = $barberShop->trial_ends_at?->format('Y-m-d\TH:i');
        $this->expires_at = $barberShop->expires_at?->format('Y-m-d\TH:i');
        $this->reminder_hours_before = (string) ($barberShop->reminder_hours_before ?? 2);
        $this->min_service_time = $barberShop->min_service_time ?? '';
        $this->business_type = $barberShop->business_type ?? 'barbershop';
        $this->staff_label = $barberShop->staff_label ?? '';
        $this->staff_label_plural = $barberShop->staff_label_plural ?? '';
        $this->shop_label = $barberShop->shop_label ?? '';
        $this->service_label = $barberShop->service_label ?? '';
        $this->currency = $barberShop->currency ?? 'Lekë';
        $this->whatsapp_enabled = (bool) ($barberShop->whatsapp_enabled ?? true);

        $this->checkWhatsAppStatus();
    }

    public function render() {
        return view('livewire.admin.barber-shops.edit', [
            'owners' => $this->getownersList(),
        ])->layout('components.layouts.app');
    }

    public function update(UpdateBarberShopAction $action) {
        $this->validate();

        // Security Lock: Only Global Admin can modify owner_id, dates, and active status
        if (!auth()->user()->is_global_admin) {
            $this->owner_id = $this->item->owner_id;
            $this->trial_ends_at = $this->item->trial_ends_at?->format('Y-m-d\TH:i');
            $this->expires_at = $this->item->expires_at?->format('Y-m-d\TH:i');
            $this->active = $this->item->active;
        }

        if ($this->logo && !is_string($this->logo)) { $this->logo = app(\App\Services\ImageUploadService::class)->upload($this->logo, 'uploads/barber-shops'); }
        if ($this->banner && !is_string($this->banner)) { $this->banner = app(\App\Services\ImageUploadService::class)->upload($this->banner, 'uploads/barber-shops'); }
        $dto = BarberShopDTO::fromArray([
            'owner_id' => $this->owner_id,
            'name' => $this->name,
            'app_name' => $this->app_name,
            'slug' => $this->slug,
            'logo' => $this->logo,
            'banner' => $this->banner,
            'primary_color' => $this->primary_color,
            'secondary_color' => $this->secondary_color,
            'trial_ends_at' => $this->trial_ends_at,
            'expires_at' => $this->expires_at,
            'active' => $this->active,
            'sms_enabled' => $this->sms_enabled,
            'reminder_hours_before' => $this->reminder_hours_before,
            'timezone' => $this->timezone,
            'max_no_show_before_block' => $this->max_no_show_before_block,
            'min_service_time' => $this->min_service_time,
            'business_type' => $this->business_type,
            'staff_label' => $this->staff_label,
            'staff_label_plural' => $this->staff_label_plural,
            'shop_label' => $this->shop_label,
            'service_label' => $this->service_label,
            'currency' => $this->currency,
        ]);
        $action->execute($this->item, $dto);

        $this->item->update([
            'whatsapp_enabled' => (bool) $this->whatsapp_enabled,
        ]);

        session()->flash('success', __('barber-shops.updated'));
        return to_route('admin.barber-shops.index');
    }

    protected function rules(): array {
        $rules = BarberShop::rules($this->item->id);
        if ($this->logo instanceof \Illuminate\Http\UploadedFile) { $rules['logo'] = ['nullable', 'image', 'max:10240']; } elseif (is_string($this->logo) && $this->logo !== '') { $rules['logo'] = ['nullable', 'string', 'max:255']; } else { $rules['logo'] = ['nullable']; }
        if ($this->banner instanceof \Illuminate\Http\UploadedFile) { $rules['banner'] = ['nullable', 'image', 'max:10240']; } elseif (is_string($this->banner) && $this->banner !== '') { $rules['banner'] = ['nullable', 'string', 'max:255']; } else { $rules['banner'] = ['nullable']; }
        return $rules;
    }
}
