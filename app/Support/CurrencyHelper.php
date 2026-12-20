<?php

namespace App\Support;

use App\Models\SiteSetting;

class CurrencyHelper
{
    /**
     * World currencies list (ISO code => [name, symbol, bdt_rate]).
     * USDT uses the Admin-configured SiteSetting::usdt_rate dynamically.
     */
    public static function currencies(): array
    {
        $usdtRate = SiteSetting::current()->usdt_rate;

        return [
            'BDT' => ['name' => 'Bangladeshi Taka', 'symbol' => '৳', 'rate' => 1.0],
            'USDT' => ['name' => 'Tether (USDT)', 'symbol' => '$', 'rate' => $usdtRate],
            'USD' => ['name' => 'US Dollar', 'symbol' => '$', 'rate' => $usdtRate],
            'EUR' => ['name' => 'Euro', 'symbol' => '€', 'rate' => round($usdtRate * 1.08, 2)],
            'GBP' => ['name' => 'British Pound', 'symbol' => '£', 'rate' => round($usdtRate * 1.27, 2)],
            'INR' => ['name' => 'Indian Rupee', 'symbol' => '₹', 'rate' => round($usdtRate / 84.0, 4)],
            'PKR' => ['name' => 'Pakistani Rupee', 'symbol' => '₨', 'rate' => round($usdtRate / 278.0, 4)],
            'NPR' => ['name' => 'Nepalese Rupee', 'symbol' => 'रू', 'rate' => round($usdtRate / 134.0, 4)],
            'LKR' => ['name' => 'Sri Lankan Rupee', 'symbol' => 'Rs', 'rate' => round($usdtRate / 295.0, 4)],
            'BTN' => ['name' => 'Bhutanese Ngultrum', 'symbol' => 'Nu.', 'rate' => round($usdtRate / 84.0, 4)],
            'MVR' => ['name' => 'Maldivian Rufiyaa', 'symbol' => 'Rf', 'rate' => round($usdtRate / 15.4, 4)],
            'AFN' => ['name' => 'Afghan Afghani', 'symbol' => '؋', 'rate' => round($usdtRate / 70.0, 4)],
            'SAR' => ['name' => 'Saudi Riyal', 'symbol' => 'SR', 'rate' => round($usdtRate / 3.75, 4)],
            'AED' => ['name' => 'UAE Dirham', 'symbol' => 'AED', 'rate' => round($usdtRate / 3.67, 4)],
            'QAR' => ['name' => 'Qatari Riyal', 'symbol' => 'QR', 'rate' => round($usdtRate / 3.64, 4)],
            'KWD' => ['name' => 'Kuwaiti Dinar', 'symbol' => 'KD', 'rate' => round($usdtRate * 3.25, 2)],
            'OMR' => ['name' => 'Omani Rial', 'symbol' => 'OMR', 'rate' => round($usdtRate * 2.60, 2)],
            'BHD' => ['name' => 'Bahraini Dinar', 'symbol' => 'BD', 'rate' => round($usdtRate * 2.65, 2)],
            'MYR' => ['name' => 'Malaysian Ringgit', 'symbol' => 'RM', 'rate' => round($usdtRate / 4.45, 4)],
            'SGD' => ['name' => 'Singapore Dollar', 'symbol' => 'S$', 'rate' => round($usdtRate / 1.34, 4)],
            'IDR' => ['name' => 'Indonesian Rupiah', 'symbol' => 'Rp', 'rate' => round($usdtRate / 15800.0, 6)],
            'THB' => ['name' => 'Thai Baht', 'symbol' => '฿', 'rate' => round($usdtRate / 34.5, 4)],
            'PHP' => ['name' => 'Philippine Peso', 'symbol' => '₱', 'rate' => round($usdtRate / 58.0, 4)],
            'VND' => ['name' => 'Vietnamese Dong', 'symbol' => '₫', 'rate' => round($usdtRate / 25400.0, 6)],
            'CNY' => ['name' => 'Chinese Yuan', 'symbol' => '¥', 'rate' => round($usdtRate / 7.25, 4)],
            'JPY' => ['name' => 'Japanese Yen', 'symbol' => '¥', 'rate' => round($usdtRate / 153.0, 4)],
            'KRW' => ['name' => 'South Korean Won', 'symbol' => '₩', 'rate' => round($usdtRate / 1390.0, 4)],
            'HKD' => ['name' => 'Hong Kong Dollar', 'symbol' => 'HK$', 'rate' => round($usdtRate / 7.78, 4)],
            'TWD' => ['name' => 'Taiwan Dollar', 'symbol' => 'NT$', 'rate' => round($usdtRate / 32.5, 4)],
            'MMK' => ['name' => 'Myanmar Kyat', 'symbol' => 'K', 'rate' => round($usdtRate / 2100.0, 4)],
            'KHR' => ['name' => 'Cambodian Riel', 'symbol' => '៛', 'rate' => round($usdtRate / 4060.0, 4)],
            'LAK' => ['name' => 'Lao Kip', 'symbol' => '₭', 'rate' => round($usdtRate / 21900.0, 6)],
            'BND' => ['name' => 'Brunei Dollar', 'symbol' => 'B$', 'rate' => round($usdtRate / 1.34, 4)],
            'MNT' => ['name' => 'Mongolian Tugrik', 'symbol' => '₮', 'rate' => round($usdtRate / 3400.0, 4)],
            'KZT' => ['name' => 'Kazakhstani Tenge', 'symbol' => '₸', 'rate' => round($usdtRate / 495.0, 4)],
            'UZS' => ['name' => 'Uzbekistani Som', 'symbol' => 'soʻm', 'rate' => round($usdtRate / 12800.0, 6)],
            'TRY' => ['name' => 'Turkish Lira', 'symbol' => '₺', 'rate' => round($usdtRate / 34.5, 4)],
            'IRR' => ['name' => 'Iranian Rial', 'symbol' => 'IRR', 'rate' => round($usdtRate / 42000.0, 6)],
            'IQD' => ['name' => 'Iraqi Dinar', 'symbol' => 'IQD', 'rate' => round($usdtRate / 1310.0, 4)],
            'ILS' => ['name' => 'Israeli Shekel', 'symbol' => '₪', 'rate' => round($usdtRate / 3.7, 4)],
            'JOD' => ['name' => 'Jordanian Dinar', 'symbol' => 'JD', 'rate' => round($usdtRate * 1.41, 2)],
            'LBP' => ['name' => 'Lebanese Pound', 'symbol' => 'L£', 'rate' => round($usdtRate / 89500.0, 6)],
            'SYP' => ['name' => 'Syrian Pound', 'symbol' => '£S', 'rate' => round($usdtRate / 13000.0, 6)],
            'YER' => ['name' => 'Yemeni Rial', 'symbol' => '﷼', 'rate' => round($usdtRate / 250.0, 4)],
            'CAD' => ['name' => 'Canadian Dollar', 'symbol' => 'C$', 'rate' => round($usdtRate / 1.39, 4)],
            'AUD' => ['name' => 'Australian Dollar', 'symbol' => 'A$', 'rate' => round($usdtRate / 1.53, 4)],
            'NZD' => ['name' => 'New Zealand Dollar', 'symbol' => 'NZ$', 'rate' => round($usdtRate / 1.69, 4)],
            'CHF' => ['name' => 'Swiss Franc', 'symbol' => 'CHF', 'rate' => round($usdtRate / 0.88, 4)],
            'SEK' => ['name' => 'Swedish Krona', 'symbol' => 'kr', 'rate' => round($usdtRate / 10.9, 4)],
            'NOK' => ['name' => 'Norwegian Krone', 'symbol' => 'kr', 'rate' => round($usdtRate / 11.0, 4)],
            'DKK' => ['name' => 'Danish Krone', 'symbol' => 'kr', 'rate' => round($usdtRate / 7.05, 4)],
            'PLN' => ['name' => 'Polish Zloty', 'symbol' => 'zł', 'rate' => round($usdtRate / 4.05, 4)],
            'CZK' => ['name' => 'Czech Koruna', 'symbol' => 'Kč', 'rate' => round($usdtRate / 23.8, 4)],
            'HUF' => ['name' => 'Hungarian Forint', 'symbol' => 'Ft', 'rate' => round($usdtRate / 385.0, 4)],
            'RON' => ['name' => 'Romanian Leu', 'symbol' => 'lei', 'rate' => round($usdtRate / 4.7, 4)],
            'BGN' => ['name' => 'Bulgarian Lev', 'symbol' => 'лв', 'rate' => round($usdtRate / 1.85, 4)],
            'RUB' => ['name' => 'Russian Ruble', 'symbol' => '₽', 'rate' => round($usdtRate / 98.0, 4)],
            'UAH' => ['name' => 'Ukrainian Hryvnia', 'symbol' => '₴', 'rate' => round($usdtRate / 41.3, 4)],
            'BYN' => ['name' => 'Belarusian Ruble', 'symbol' => 'Br', 'rate' => round($usdtRate / 3.27, 4)],
            'ISK' => ['name' => 'Icelandic Krona', 'symbol' => 'kr', 'rate' => round($usdtRate / 138.0, 4)],
            'RSD' => ['name' => 'Serbian Dinar', 'symbol' => 'din', 'rate' => round($usdtRate / 110.0, 4)],
            'BAM' => ['name' => 'Bosnia Convertible Mark', 'symbol' => 'KM', 'rate' => round($usdtRate / 1.85, 4)],
            'MKD' => ['name' => 'Macedonian Denar', 'symbol' => 'ден', 'rate' => round($usdtRate / 58.0, 4)],
            'ALL' => ['name' => 'Albanian Lek', 'symbol' => 'L', 'rate' => round($usdtRate / 93.0, 4)],
            'MDL' => ['name' => 'Moldovan Leu', 'symbol' => 'L', 'rate' => round($usdtRate / 18.0, 4)],
            'GEL' => ['name' => 'Georgian Lari', 'symbol' => '₾', 'rate' => round($usdtRate / 2.73, 4)],
            'AMD' => ['name' => 'Armenian Dram', 'symbol' => '֏', 'rate' => round($usdtRate / 388.0, 4)],
            'AZN' => ['name' => 'Azerbaijani Manat', 'symbol' => '₼', 'rate' => round($usdtRate / 1.70, 4)],
            'EGP' => ['name' => 'Egyptian Pound', 'symbol' => 'E£', 'rate' => round($usdtRate / 49.0, 4)],
            'NGN' => ['name' => 'Nigerian Naira', 'symbol' => '₦', 'rate' => round($usdtRate / 1650.0, 4)],
            'ZAR' => ['name' => 'South African Rand', 'symbol' => 'R', 'rate' => round($usdtRate / 18.1, 4)],
            'KES' => ['name' => 'Kenyan Shilling', 'symbol' => 'KSh', 'rate' => round($usdtRate / 129.0, 4)],
            'GHS' => ['name' => 'Ghanaian Cedi', 'symbol' => 'GH₵', 'rate' => round($usdtRate / 16.0, 4)],
            'ETB' => ['name' => 'Ethiopian Birr', 'symbol' => 'Br', 'rate' => round($usdtRate / 122.0, 4)],
            'MAD' => ['name' => 'Moroccan Dirham', 'symbol' => 'MAD', 'rate' => round($usdtRate / 10.0, 4)],
            'DZD' => ['name' => 'Algerian Dinar', 'symbol' => 'DA', 'rate' => round($usdtRate / 134.0, 4)],
            'TND' => ['name' => 'Tunisian Dinar', 'symbol' => 'DT', 'rate' => round($usdtRate / 3.12, 4)],
            'LYD' => ['name' => 'Libyan Dinar', 'symbol' => 'LD', 'rate' => round($usdtRate / 4.85, 4)],
            'SDG' => ['name' => 'Sudanese Pound', 'symbol' => 'SDG', 'rate' => round($usdtRate / 600.0, 4)],
            'TZS' => ['name' => 'Tanzanian Shilling', 'symbol' => 'TSh', 'rate' => round($usdtRate / 2650.0, 4)],
            'UGX' => ['name' => 'Ugandan Shilling', 'symbol' => 'USh', 'rate' => round($usdtRate / 3680.0, 4)],
            'RWF' => ['name' => 'Rwandan Franc', 'symbol' => 'FRw', 'rate' => round($usdtRate / 1360.0, 4)],
            'XOF' => ['name' => 'West African CFA Franc', 'symbol' => 'CFA', 'rate' => round($usdtRate / 620.0, 4)],
            'XAF' => ['name' => 'Central African CFA Franc', 'symbol' => 'FCFA', 'rate' => round($usdtRate / 620.0, 4)],
            'ZMW' => ['name' => 'Zambian Kwacha', 'symbol' => 'ZK', 'rate' => round($usdtRate / 27.0, 4)],
            'ZWL' => ['name' => 'Zimbabwean Dollar', 'symbol' => 'Z$', 'rate' => round($usdtRate / 25.0, 4)],
            'MWK' => ['name' => 'Malawian Kwacha', 'symbol' => 'MK', 'rate' => round($usdtRate / 1730.0, 4)],
            'MZN' => ['name' => 'Mozambican Metical', 'symbol' => 'MT', 'rate' => round($usdtRate / 64.0, 4)],
            'AOA' => ['name' => 'Angolan Kwanza', 'symbol' => 'Kz', 'rate' => round($usdtRate / 915.0, 4)],
            'BWP' => ['name' => 'Botswana Pula', 'symbol' => 'P', 'rate' => round($usdtRate / 13.6, 4)],
            'NAD' => ['name' => 'Namibian Dollar', 'symbol' => 'N$', 'rate' => round($usdtRate / 18.1, 4)],
            'MUR' => ['name' => 'Mauritian Rupee', 'symbol' => '₨', 'rate' => round($usdtRate / 46.5, 4)],
            'SCR' => ['name' => 'Seychellois Rupee', 'symbol' => 'SR', 'rate' => round($usdtRate / 13.5, 4)],
            'MGA' => ['name' => 'Malagasy Ariary', 'symbol' => 'Ar', 'rate' => round($usdtRate / 4600.0, 4)],
            'SOS' => ['name' => 'Somali Shilling', 'symbol' => 'Sh', 'rate' => round($usdtRate / 570.0, 4)],
            'DJF' => ['name' => 'Djiboutian Franc', 'symbol' => 'Fdj', 'rate' => round($usdtRate / 178.0, 4)],
            'ERN' => ['name' => 'Eritrean Nakfa', 'symbol' => 'Nfk', 'rate' => round($usdtRate / 15.0, 4)],
            'SSP' => ['name' => 'South Sudanese Pound', 'symbol' => '£', 'rate' => round($usdtRate / 1300.0, 4)],
            'CDF' => ['name' => 'Congolese Franc', 'symbol' => 'FC', 'rate' => round($usdtRate / 2850.0, 4)],
            'BIF' => ['name' => 'Burundian Franc', 'symbol' => 'FBu', 'rate' => round($usdtRate / 2900.0, 4)],
            'GMD' => ['name' => 'Gambian Dalasi', 'symbol' => 'D', 'rate' => round($usdtRate / 70.0, 4)],
            'GNF' => ['name' => 'Guinean Franc', 'symbol' => 'FG', 'rate' => round($usdtRate / 8600.0, 6)],
            'LRD' => ['name' => 'Liberian Dollar', 'symbol' => 'L$', 'rate' => round($usdtRate / 192.0, 4)],
            'SLL' => ['name' => 'Sierra Leonean Leone', 'symbol' => 'Le', 'rate' => round($usdtRate / 22.5, 4)],
            'CVE' => ['name' => 'Cape Verdean Escudo', 'symbol' => 'Esc', 'rate' => round($usdtRate / 104.0, 4)],
            'MRU' => ['name' => 'Mauritanian Ouguiya', 'symbol' => 'UM', 'rate' => round($usdtRate / 39.8, 4)],
            'STN' => ['name' => 'Sao Tome Dobra', 'symbol' => 'Db', 'rate' => round($usdtRate / 23.0, 4)],
            'SZL' => ['name' => 'Swazi Lilangeni', 'symbol' => 'E', 'rate' => round($usdtRate / 18.1, 4)],
            'LSL' => ['name' => 'Lesotho Loti', 'symbol' => 'L', 'rate' => round($usdtRate / 18.1, 4)],
            'KMF' => ['name' => 'Comorian Franc', 'symbol' => 'CF', 'rate' => round($usdtRate / 465.0, 4)],
            'BRL' => ['name' => 'Brazilian Real', 'symbol' => 'R$', 'rate' => round($usdtRate / 5.8, 4)],
            'MXN' => ['name' => 'Mexican Peso', 'symbol' => 'MX$', 'rate' => round($usdtRate / 20.2, 4)],
            'ARS' => ['name' => 'Argentine Peso', 'symbol' => '$', 'rate' => round($usdtRate / 1000.0, 4)],
            'CLP' => ['name' => 'Chilean Peso', 'symbol' => '$', 'rate' => round($usdtRate / 970.0, 4)],
            'COP' => ['name' => 'Colombian Peso', 'symbol' => '$', 'rate' => round($usdtRate / 4400.0, 4)],
            'PEN' => ['name' => 'Peruvian Sol', 'symbol' => 'S/', 'rate' => round($usdtRate / 3.78, 4)],
            'UYU' => ['name' => 'Uruguayan Peso', 'symbol' => '$U', 'rate' => round($usdtRate / 42.0, 4)],
            'PYG' => ['name' => 'Paraguayan Guarani', 'symbol' => '₲', 'rate' => round($usdtRate / 7800.0, 6)],
            'BOB' => ['name' => 'Bolivian Boliviano', 'symbol' => 'Bs', 'rate' => round($usdtRate / 6.91, 4)],
            'VES' => ['name' => 'Venezuelan Bolivar', 'symbol' => 'Bs.', 'rate' => round($usdtRate / 45.0, 4)],
            'GYD' => ['name' => 'Guyanese Dollar', 'symbol' => 'G$', 'rate' => round($usdtRate / 209.0, 4)],
            'SRD' => ['name' => 'Surinamese Dollar', 'symbol' => '$', 'rate' => round($usdtRate / 35.0, 4)],
            'CRC' => ['name' => 'Costa Rican Colon', 'symbol' => '₡', 'rate' => round($usdtRate / 512.0, 4)],
            'PAB' => ['name' => 'Panamanian Balboa', 'symbol' => 'B/.', 'rate' => $usdtRate],
            'GTQ' => ['name' => 'Guatemalan Quetzal', 'symbol' => 'Q', 'rate' => round($usdtRate / 7.72, 4)],
            'HNL' => ['name' => 'Honduran Lempira', 'symbol' => 'L', 'rate' => round($usdtRate / 25.0, 4)],
            'NIO' => ['name' => 'Nicaraguan Cordoba', 'symbol' => 'C$', 'rate' => round($usdtRate / 36.8, 4)],
            'BZD' => ['name' => 'Belize Dollar', 'symbol' => 'BZ$', 'rate' => round($usdtRate / 2.0, 4)],
            'CUP' => ['name' => 'Cuban Peso', 'symbol' => '$', 'rate' => round($usdtRate / 24.0, 4)],
            'DOP' => ['name' => 'Dominican Peso', 'symbol' => 'RD$', 'rate' => round($usdtRate / 60.0, 4)],
            'HTG' => ['name' => 'Haitian Gourde', 'symbol' => 'G', 'rate' => round($usdtRate / 131.0, 4)],
            'JMD' => ['name' => 'Jamaican Dollar', 'symbol' => 'J$', 'rate' => round($usdtRate / 157.0, 4)],
            'TTD' => ['name' => 'Trinidad & Tobago Dollar', 'symbol' => 'TT$', 'rate' => round($usdtRate / 6.78, 4)],
            'BBD' => ['name' => 'Barbadian Dollar', 'symbol' => 'Bds$', 'rate' => round($usdtRate / 2.0, 4)],
            'BSD' => ['name' => 'Bahamian Dollar', 'symbol' => 'B$', 'rate' => $usdtRate],
            'XCD' => ['name' => 'East Caribbean Dollar', 'symbol' => 'EC$', 'rate' => round($usdtRate / 2.7, 4)],
            'KGS' => ['name' => 'Kyrgyzstani Som', 'symbol' => 'с', 'rate' => round($usdtRate / 86.0, 4)],
            'TJS' => ['name' => 'Tajikistani Somoni', 'symbol' => 'SM', 'rate' => round($usdtRate / 10.6, 4)],
            'TMT' => ['name' => 'Turkmenistani Manat', 'symbol' => 'T', 'rate' => round($usdtRate / 3.5, 4)],
            'KPW' => ['name' => 'North Korean Won', 'symbol' => '₩', 'rate' => round($usdtRate / 900.0, 4)],
            'FJD' => ['name' => 'Fijian Dollar', 'symbol' => 'FJ$', 'rate' => round($usdtRate / 2.26, 4)],
            'PGK' => ['name' => 'Papua New Guinean Kina', 'symbol' => 'K', 'rate' => round($usdtRate / 3.95, 4)],
            'SBD' => ['name' => 'Solomon Islands Dollar', 'symbol' => 'SI$', 'rate' => round($usdtRate / 8.4, 4)],
            'VUV' => ['name' => 'Vanuatu Vatu', 'symbol' => 'VT', 'rate' => round($usdtRate / 119.0, 4)],
            'WST' => ['name' => 'Samoan Tala', 'symbol' => 'T', 'rate' => round($usdtRate / 2.75, 4)],
            'TOP' => ['name' => 'Tongan Paanga', 'symbol' => 'T$', 'rate' => round($usdtRate / 2.36, 4)],
        ];
    }

    /**
     * Maps country name => default ISO currency code.
     */
    public static function countryToCurrencyMap(): array
    {
        return [
            'Bangladesh' => 'BDT', 'Afghanistan' => 'AFN', 'Albania' => 'ALL', 'Algeria' => 'DZD',
            'Andorra' => 'EUR', 'Angola' => 'AOA', 'Antigua and Barbuda' => 'XCD', 'Argentina' => 'ARS',
            'Armenia' => 'AMD', 'Australia' => 'AUD', 'Austria' => 'EUR', 'Azerbaijan' => 'AZN',
            'Bahamas' => 'BSD', 'Bahrain' => 'BHD', 'Barbados' => 'BBD', 'Belarus' => 'BYN',
            'Belgium' => 'EUR', 'Belize' => 'BZD', 'Benin' => 'XOF', 'Bhutan' => 'BTN',
            'Bolivia' => 'BOB', 'Bosnia and Herzegovina' => 'BAM', 'Botswana' => 'BWP', 'Brazil' => 'BRL',
            'Brunei' => 'BND', 'Bulgaria' => 'BGN', 'Burkina Faso' => 'XOF', 'Burundi' => 'BIF',
            'Cabo Verde' => 'CVE', 'Cape Verde' => 'CVE', 'Cambodia' => 'KHR', 'Cameroon' => 'XAF',
            'Canada' => 'CAD', 'Central African Republic' => 'XAF', 'Chad' => 'XAF', 'Chile' => 'CLP',
            'China' => 'CNY', 'Colombia' => 'COP', 'Comoros' => 'KMF', 'Congo' => 'XAF',
            'Costa Rica' => 'CRC', 'Croatia' => 'EUR', 'Cuba' => 'CUP', 'Cyprus' => 'EUR',
            'Czech Republic' => 'CZK', 'Czechia' => 'CZK', 'Denmark' => 'DKK', 'Djibouti' => 'DJF',
            'Dominica' => 'XCD', 'Dominican Republic' => 'DOP', 'DR Congo' => 'CDF', 'Ecuador' => 'USD',
            'Egypt' => 'EGP', 'El Salvador' => 'USD', 'Equatorial Guinea' => 'XAF', 'Eritrea' => 'ERN',
            'Estonia' => 'EUR', 'Eswatini' => 'SZL', 'Ethiopia' => 'ETB', 'Fiji' => 'FJD',
            'Finland' => 'EUR', 'France' => 'EUR', 'Gabon' => 'XAF', 'Gambia' => 'GMD',
            'Georgia' => 'GEL', 'Germany' => 'EUR', 'Ghana' => 'GHS', 'Greece' => 'EUR',
            'Grenada' => 'XCD', 'Guatemala' => 'GTQ', 'Guinea' => 'GNF', 'Guinea-Bissau' => 'XOF',
            'Guyana' => 'GYD', 'Haiti' => 'HTG', 'Honduras' => 'HNL', 'Hong Kong' => 'HKD',
            'Hungary' => 'HUF', 'Iceland' => 'ISK', 'India' => 'INR', 'Indonesia' => 'IDR',
            'Iran' => 'IRR', 'Iraq' => 'IQD', 'Ireland' => 'EUR', 'Israel' => 'ILS',
            'Italy' => 'EUR', 'Ivory Coast' => 'XOF', 'Jamaica' => 'JMD', 'Japan' => 'JPY',
            'Jordan' => 'JOD', 'Kazakhstan' => 'KZT', 'Kenya' => 'KES', 'Kiribati' => 'AUD',
            'Kosovo' => 'EUR', 'Kuwait' => 'KWD', 'Kyrgyzstan' => 'KGS', 'Laos' => 'LAK',
            'Latvia' => 'EUR', 'Lebanon' => 'LBP', 'Lesotho' => 'LSL', 'Liberia' => 'LRD',
            'Libya' => 'LYD', 'Liechtenstein' => 'CHF', 'Lithuania' => 'EUR', 'Luxembourg' => 'EUR',
            'Madagascar' => 'MGA', 'Malawi' => 'MWK', 'Malaysia' => 'MYR', 'Maldives' => 'MVR',
            'Mali' => 'XOF', 'Malta' => 'EUR', 'Marshall Islands' => 'USD', 'Mauritania' => 'MRU',
            'Mauritius' => 'MUR', 'Mexico' => 'MXN', 'Micronesia' => 'USD', 'Moldova' => 'MDL',
            'Monaco' => 'EUR', 'Mongolia' => 'MNT', 'Montenegro' => 'EUR', 'Morocco' => 'MAD',
            'Mozambique' => 'MZN', 'Myanmar' => 'MMK', 'Namibia' => 'NAD', 'Nauru' => 'AUD',
            'Nepal' => 'NPR', 'Netherlands' => 'EUR', 'New Zealand' => 'NZD', 'Nicaragua' => 'NIO',
            'Niger' => 'XOF', 'Nigeria' => 'NGN', 'North Korea' => 'KPW', 'North Macedonia' => 'MKD',
            'Norway' => 'NOK', 'Oman' => 'OMR', 'Pakistan' => 'PKR', 'Palau' => 'USD',
            'Palestine' => 'ILS', 'Panama' => 'PAB', 'Papua New Guinea' => 'PGK', 'Paraguay' => 'PYG',
            'Peru' => 'PEN', 'Philippines' => 'PHP', 'Poland' => 'PLN', 'Portugal' => 'EUR',
            'Qatar' => 'QAR', 'Romania' => 'RON', 'Russia' => 'RUB', 'Rwanda' => 'RWF',
            'Saint Kitts and Nevis' => 'XCD', 'Saint Lucia' => 'XCD', 'Saint Vincent and the Grenadines' => 'XCD',
            'Samoa' => 'WST', 'San Marino' => 'EUR', 'Sao Tome and Principe' => 'STN', 'Saudi Arabia' => 'SAR',
            'Senegal' => 'XOF', 'Serbia' => 'RSD', 'Seychelles' => 'SCR', 'Sierra Leone' => 'SLL',
            'Singapore' => 'SGD', 'Slovakia' => 'EUR', 'Slovenia' => 'EUR', 'Solomon Islands' => 'SBD',
            'Somalia' => 'SOS', 'South Africa' => 'ZAR', 'South Korea' => 'KRW', 'South Sudan' => 'SSP',
            'Spain' => 'EUR', 'Sri Lanka' => 'LKR', 'Sudan' => 'SDG', 'Suriname' => 'SRD',
            'Sweden' => 'SEK', 'Switzerland' => 'CHF', 'Syria' => 'SYP', 'Taiwan' => 'TWD',
            'Tajikistan' => 'TJS', 'Tanzania' => 'TZS', 'Thailand' => 'THB', 'Timor-Leste' => 'USD',
            'Togo' => 'XOF', 'Tonga' => 'TOP', 'Trinidad and Tobago' => 'TTD', 'Tunisia' => 'TND',
            'Turkey' => 'TRY', 'Turkmenistan' => 'TMT', 'Tuvalu' => 'AUD', 'Uganda' => 'UGX',
            'Ukraine' => 'UAH', 'United Arab Emirates' => 'AED', 'United Kingdom' => 'GBP',
            'United States' => 'USD', 'Uruguay' => 'UYU', 'Uzbekistan' => 'UZS', 'Vanuatu' => 'VUV',
            'Vatican City' => 'EUR', 'Venezuela' => 'VES', 'Vietnam' => 'VND', 'Yemen' => 'YER',
            'Zambia' => 'ZMW', 'Zimbabwe' => 'ZWL',
            'Antigua And Barbuda' => 'XCD', 'East Timor' => 'USD', 'Fiji Islands' => 'FJD',
            'Saint Kitts And Nevis' => 'XCD', 'Saint Vincent' => 'XCD', 'São Tomé and Príncipe' => 'STN',
            'The Bahamas' => 'BSD', 'Trinidad And Tobago' => 'TTD',
        ];
    }

    public static function defaultCurrencyForCountry(string $country): string
    {
        $map = self::countryToCurrencyMap();
        return $map[trim($country)] ?? 'USD';
    }

    public static function isValidCode(string $code): bool
    {
        return array_key_exists(strtoupper(trim($code)), self::currencies());
    }

    public static function formatFromBdt(float $bdtAmount, string $code): string
    {
        $curr = strtoupper(trim($code));
        $all = self::currencies();
        $meta = $all[$curr] ?? $all['BDT'];
        $rate = max(0.00001, (float) $meta['rate']);
        $val = round($bdtAmount / $rate, 2);

        if ($curr === 'BDT') {
            return '৳'.number_format($val, 2);
        }
        if ($curr === 'USDT') {
            return '$'.number_format($val, 2).' USDT';
        }

        return $meta['symbol'].number_format($val, 2).' '.$curr;
    }

    public static function convertFromBdt(float $bdtAmount, string $code): float
    {
        $curr = strtoupper(trim($code));
        $all = self::currencies();
        $meta = $all[$curr] ?? $all['BDT'];
        $rate = max(0.00001, (float) $meta['rate']);

        return round($bdtAmount / $rate, 2);
    }

    public static function dropdownOptions(): array
    {
        $list = [];
        foreach (self::currencies() as $code => $meta) {
            $list[] = [
                'code' => $code,
                'name' => $meta['name'],
                'symbol' => $meta['symbol'],
                'rate' => (float) $meta['rate'],
                'label' => "{$code} — {$meta['name']} ({$meta['symbol']})",
            ];
        }

        return $list;
    }
}
