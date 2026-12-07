<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Order;
use App\Models\OrderReceive;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderCreationService
{
    public function buildOrderPayload(array $sender, array $receivers, ?string $actorName = null): array
    {
        $actor = $actorName ?? (Auth::user()->name ?? null);
        $parcelAmount = count($receivers);
        $parcelTotal = collect($receivers)->sum(fn ($receiver) => (float) Arr::get($receiver, 'parcel_pice', 0));

        $responseSender = [
            'code' => self::generateOrderCode(),
            'customer_name' => $sender['sender_name'] ?? '',
            'customer_mobile' => $this->normalizeMobile($sender['sender_mobile'] ?? ''),
            'customer_address' => $sender['sender_address'] ?? '',
            'province_name' => $sender['sender_province_text'] ?? '',
            'amphures_name' => $sender['sender_amphure_text'] ?? '',
            'district_name' => $sender['sender_district_text'] ?? '',
            'zip_code' => $sender['sender_zip_code'] ?? '',
            'car_id' => $sender['driver_car_id'] ?? '',
            'driver_name' => $sender['driver_name'] ?? '',
            'driver_mobile' => $sender['driver_mobile'] ?? '',
            'parcel_amount' => $parcelAmount,
            'parcel_total' => $parcelTotal,
            'order_status' => 'waiting',
            'created_by' => $actor,
            'updated_by' => $actor,
        ];

        $responseSenderContact = [
            'name' => $sender['sender_name'] ?? '',
            'mobile' => $this->normalizeMobile($sender['sender_mobile'] ?? ''),
            'address' => $sender['sender_address'] ?? '',
            'province_id' => $sender['sender_province'] ?? null,
            'amphure_id' => $sender['sender_amphure'] ?? null,
            'district_id' => $sender['sender_district'] ?? null,
            'province_name' => $sender['sender_province_text'] ?? '',
            'amphure_name' => $sender['sender_amphure_text'] ?? '',
            'district_name' => $sender['sender_district_text'] ?? '',
            'zip_code' => $sender['sender_zip_code'] ?? '',
        ];

        $responseReceivers = [];
        foreach ($receivers as $key => $receiver) {
            $responseReceivers[$key] = [
                'parcel_code' => self::generateParcelCode(),
                'parcel_description' => $receiver['parcel_description'] ?? null,
                'receive_name' => $receiver['receive_name'] ?? null,
                'receive_mobile' => $this->normalizeMobile($receiver['receive_mobile'] ?? ''),
                'receive_address' => $receiver['receive_address'] ?? null,
                'province_id' => $receiver['receive_province'] ?? null,
                'amphures_id' => $receiver['receive_amphure'] ?? null,
                'district_id' => $receiver['receive_district'] ?? null,
                'province_name' => $receiver['receive_province_text'] ?? null,
                'amphures_name' => $receiver['receive_amphure_text'] ?? null,
                'district_name' => $receiver['receive_district_text'] ?? null,
                'zip_code' => $receiver['receive_zip_code'] ?? null,
                'parcel_pickup_type' => (Arr::get($receiver, 'pickup_type', 0) == '1') ? 'pickup' : 'delivery',
                'payment_type' => (Arr::get($receiver, 'payment_type', '1') == '1') ? 'immediately' : 'on_delivery',
                'delivery_status' => 'waiting',
                'payment_status' => 'waiting',
                'parcel_pice' => $receiver['parcel_pice'] ?? 0,
                'created_by' => $actor,
                'updated_by' => $actor,
            ];
        }

        return [
            'sender' => $responseSender,
            'sender_contact' => $responseSenderContact,
            'receivers' => $responseReceivers,
        ];
    }

    public function createOrder(array $dataArray): Order
    {
        return DB::transaction(function () use ($dataArray) {
            $order = Order::create($dataArray['sender']);
            $receivers = [];

            foreach (Arr::get($dataArray, 'receivers', []) as $value) {
                $value['order_id'] = $order->id;
                $receivers[] = OrderReceive::create($value);
            }

            $this->syncContactsFromOrderData($dataArray);

            $order['receivers'] = $receivers;

            return $order;
        });
    }

    public function syncContactsFromOrderData(array $data): void
    {
        $sender = Arr::get($data, 'sender_contact', []);

        $this->syncContact('sender', [
            'name' => Arr::get($sender, 'name'),
            'mobile' => Arr::get($sender, 'mobile'),
            'address' => Arr::get($sender, 'address'),
            'province_id' => Arr::get($sender, 'province_id'),
            'amphure_id' => Arr::get($sender, 'amphure_id'),
            'district_id' => Arr::get($sender, 'district_id'),
            'province_name' => Arr::get($sender, 'province_name'),
            'amphure_name' => Arr::get($sender, 'amphure_name'),
            'district_name' => Arr::get($sender, 'district_name'),
            'zip_code' => Arr::get($sender, 'zip_code'),
        ]);

        foreach (Arr::get($data, 'receivers', []) as $receiver) {
            $this->syncContact('receiver', [
                'name' => Arr::get($receiver, 'receive_name'),
                'mobile' => Arr::get($receiver, 'receive_mobile'),
                'address' => Arr::get($receiver, 'receive_address'),
                'province_id' => Arr::get($receiver, 'province_id'),
                'amphure_id' => Arr::get($receiver, 'amphures_id'),
                'district_id' => Arr::get($receiver, 'district_id'),
                'province_name' => Arr::get($receiver, 'province_name'),
                'amphure_name' => Arr::get($receiver, 'amphures_name'),
                'district_name' => Arr::get($receiver, 'district_name'),
                'zip_code' => Arr::get($receiver, 'zip_code'),
            ]);
        }
    }

    public function normalizeMobile(?string $mobile): string
    {
        return preg_replace('/\D/', '', (string) $mobile) ?: '';
    }

    public static function generateOrderCode(): string
    {
        $uuid = substr(str_replace('-', '', Str::uuid()->toString()), 0, 5);

        return strtoupper('OR' . date('Y') . $uuid);
    }

    public static function generateParcelCode(): string
    {
        $uuid = substr(str_replace('-', '', Str::uuid()->toString()), 0, 9);

        return strtoupper('P' . date('Y') . $uuid);
    }

    private function syncContact(string $type, array $payload): void
    {
        $mobile = preg_replace('/\D/', '', (string) Arr::get($payload, 'mobile'));
        $name = trim((string) Arr::get($payload, 'name'));

        if ($mobile === '' || $name === '') {
            return;
        }

        $existingContacts = Contact::where('mobile', $mobile)->get();
        $contact = $existingContacts->firstWhere('type', 'both')
            ?: $existingContacts->firstWhere('type', $type);

        if (! $contact) {
            $contact = $existingContacts->first();

            if ($contact) {
                $contact->type = 'both';
            }
        }

        if ($contact && $contact->type !== 'both' && $existingContacts->contains(fn ($existing) => ! in_array($existing->type, [$type, 'both'], true))) {
            $contact->type = 'both';
        }

        if (! $contact) {
            $contact = new Contact([
                'type' => $type,
                'mobile' => $mobile,
            ]);
        }

        if (! $contact->exists) {
            $contact->created_by = Auth::user()->name ?? null;
        }

        $contact->fill([
            'name' => $name,
            'address' => Arr::get($payload, 'address'),
            'province_id' => Arr::get($payload, 'province_id'),
            'amphure_id' => Arr::get($payload, 'amphure_id'),
            'district_id' => Arr::get($payload, 'district_id'),
            'province_name' => Arr::get($payload, 'province_name'),
            'amphure_name' => Arr::get($payload, 'amphure_name'),
            'district_name' => Arr::get($payload, 'district_name'),
            'zip_code' => Arr::get($payload, 'zip_code'),
            'updated_by' => Auth::user()->name ?? null,
        ]);

        $contact->save();
    }
}
