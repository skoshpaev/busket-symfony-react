<?php

namespace App\Enum;

enum SiteSettingKey: string
{
    case WorkshopName = 'workshop_name';
    case Tagline = 'tagline';
    case Intro = 'intro';
    case ContactEmail = 'contact_email';
    case ContactPhone = 'contact_phone';
    case WhatsAppNumber = 'whatsapp_number';
    case WorkshopArea = 'workshop_area';
    case BusinessHours = 'business_hours';
    case DeliveryAreas = 'delivery_areas';
    case DeliveryCost = 'delivery_cost';
    case Currency = 'currency';
    case OrderProcess = 'order_process';
    case PrivacyPolicy = 'privacy_policy';

    public function label(): string
    {
        return match ($this) {
            self::WorkshopName => 'Название мастерской',
            self::Tagline => 'Короткая фраза на главной',
            self::Intro => 'Вступление на главной',
            self::ContactEmail => 'Электронная почта',
            self::ContactPhone => 'Телефон',
            self::WhatsAppNumber => 'Номер WhatsApp',
            self::WorkshopArea => 'Район мастерской',
            self::BusinessHours => 'Часы работы или ответа',
            self::DeliveryAreas => 'Районы доставки',
            self::DeliveryCost => 'Стоимость доставки',
            self::Currency => 'Валюта',
            self::OrderProcess => 'Порядок заказа',
            self::PrivacyPolicy => 'Политика конфиденциальности',
        };
    }

    public static function publicValues(): array
    {
        return array_map(static fn (self $key): string => $key->value, self::cases());
    }

    public static function choices(): array
    {
        $choices = [];
        foreach (self::cases() as $key) {
            $choices[$key->label()] = $key->value;
        }

        return $choices;
    }
}
