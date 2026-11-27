<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Currency and locale (AD-12)
    |--------------------------------------------------------------------------
    |
    | Money is stored and returned as a decimal string with two fraction digits.
    | An organization may override the currency, but a single balance never
    | mixes currencies. Multi-currency pricing in one charge is out of scope.
    |
    */

    'currency' => 'BDT',

    'currency_per_org' => true,

    'locale' => 'en',

    'date_format' => 'd M Y',

    /*
    |--------------------------------------------------------------------------
    | Optional VAT / tax lines
    |--------------------------------------------------------------------------
    |
    | VAT appears on invoices as a configurable line only. Tax filing and
    | general-ledger accounting remain non-goals.
    |
    */

    'vat' => [
        'enabled' => false,
        'rate' => 0,
    ],

    /*
    |--------------------------------------------------------------------------
    | SMS channel seam
    |--------------------------------------------------------------------------
    |
    | No gateway dependency is installed. This flag reserves the channel for a
    | later feature without changing the notification contract.
    |
    */

    'sms' => [
        'enabled' => false,
    ],

];
