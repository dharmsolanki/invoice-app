<?php

namespace App\Support;

class Declaration
{
    public const VERSION = '2026-11-v1';

    public static function text(): string
    {
        return 'I confirm that the business name, GSTIN and other details I enter are correct and belong to my business. '
            . 'I understand that this app only helps me record and print invoices and does not give tax or legal advice. '
            . 'I am solely responsible for every invoice I create, including the GST rates charged, the amounts, '
            . 'and the type of document I issue, and for any tax, penalty or claim that arises from them.';
    }
}