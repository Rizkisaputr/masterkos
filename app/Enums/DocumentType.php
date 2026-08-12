<?php

namespace App\Enums;

enum DocumentType: string
{
    case IdentityCard = 'identity_card';
    case TaxNumber = 'tax_number';
    case FamilyCard = 'family_card';
    case EmploymentLetter = 'employment_letter';
    case SalarySlip = 'salary_slip';
    case BankStatement = 'bank_statement';
    case RentalContract = 'rental_contract';
    case Photo = 'photo';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::IdentityCard => 'KTP',
            self::TaxNumber => 'NPWP',
            self::FamilyCard => 'Kartu Keluarga',
            self::EmploymentLetter => 'Surat Kerja',
            self::SalarySlip => 'Slip Gaji',
            self::BankStatement => 'Rekening Koran',
            self::RentalContract => 'Kontrak Sewa',
            self::Photo => 'Foto',
            self::Other => 'Lainnya',
        };
    }
}