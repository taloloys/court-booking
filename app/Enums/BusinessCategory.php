<?php

namespace App\Enums;

enum BusinessCategory: string
{
    case SportsCourt = 'sports_court';
    case SalonSpa = 'salon_spa';
    case Clinic = 'clinic';
    case Studio = 'studio';
    case Rental = 'rental';
    case Events = 'events';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::SportsCourt => 'Sports & Courts',
            self::SalonSpa => 'Salon & Spa',
            self::Clinic => 'Clinic & Wellness',
            self::Studio => 'Studio & Creative',
            self::Rental => 'Rentals & Bays',
            self::Events => 'Event Spaces',
            self::Other => 'Other Services',
        };
    }

    public function defaultUnitLabel(): string
    {
        return match ($this) {
            self::SportsCourt => 'Court',
            self::SalonSpa => 'Chair',
            self::Clinic => 'Room',
            self::Studio => 'Studio',
            self::Rental => 'Bay',
            self::Events => 'Space',
            self::Other => 'Slot',
        };
    }

    public function defaultSessionLabel(): string
    {
        return match ($this) {
            self::SportsCourt => 'Open Play',
            self::SalonSpa => 'Walk-In Queue',
            self::Clinic => 'Patient Queue',
            self::Studio => 'Group Session',
            self::Rental => 'Batch Queue',
            self::Events => 'Guest Check-In',
            self::Other => 'Group Session',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::SportsCourt => 'lime',
            self::SalonSpa => 'waitlisted',
            self::Clinic => 'checked_in',
            self::Studio => 'confirmed',
            self::Rental, self::Events, self::Other => 'default',
        };
    }
}
