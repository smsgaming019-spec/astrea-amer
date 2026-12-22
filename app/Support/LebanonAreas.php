<?php

namespace App\Support;

/**
 * Suggestions for the "Add your area" field (owner decision 2026-12-23). Only suggestions:
 * the field still accepts any text, so a street or a village not listed here is fine.
 */
final class LebanonAreas
{
    /** English => Arabic, grouped loosely from north to south. */
    public const ALL = [
        // Beirut
        'Beirut' => 'بيروت', 'Achrafieh' => 'الأشرفية', 'Hamra' => 'الحمرا', 'Verdun' => 'فردان', 'Mar Mikhael' => 'مار مخايل',
        'Gemmayzeh' => 'الجميزة', 'Ras Beirut' => 'رأس بيروت', 'Badaro' => 'بدارو', 'Mazraa' => 'المزرعة', 'Downtown Beirut' => 'وسط بيروت',
        // Mount Lebanon
        'Jounieh' => 'جونية', 'Kaslik' => 'الكسليك', 'Jbeil (Byblos)' => 'جبيل', 'Antelias' => 'أنطلياس', 'Jal el Dib' => 'جل الديب',
        'Dbayeh' => 'ضبية', 'Zalka' => 'الزلقا', 'Dekwaneh' => 'الدكوانة', 'Sin el Fil' => 'سن الفيل', 'Hazmieh' => 'الحازمية',
        'Baabda' => 'بعبدا', 'Dahieh' => 'الضاحية', 'Choueifat' => 'الشويفات', 'Khaldeh' => 'خلدة', 'Aley' => 'عاليه',
        'Bhamdoun' => 'بحمدون', 'Broummana' => 'برمانا', 'Beit Mery' => 'بيت مري', 'Bikfaya' => 'بكفيا', 'Damour' => 'الدامور',
        'Chouf' => 'الشوف', 'Beiteddine' => 'بيت الدين', 'Deir el Qamar' => 'دير القمر', 'Batroun' => 'البترون', 'Faraya' => 'فاريا',
        // North
        'Tripoli' => 'طرابلس', 'Mina' => 'الميناء', 'Zgharta' => 'زغرتا', 'Ehden' => 'إهدن', 'Bsharri' => 'بشري',
        'Koura' => 'الكورة', 'Chekka' => 'شكا', 'Halba' => 'حلبا', 'Akkar' => 'عكار', 'Minieh' => 'المنية',
        // Bekaa and Baalbek-Hermel
        'Zahle' => 'زحلة', 'Chtaura' => 'شتورة', 'Baalbek' => 'بعلبك', 'Hermel' => 'الهرمل', 'Bar Elias' => 'برالياس',
        'Jeb Jannine' => 'جب جنين', 'Rachaya' => 'راشيا', 'Anjar' => 'عنجر',
        // South and Nabatieh
        'Saida (Sidon)' => 'صيدا', 'Sour (Tyre)' => 'صور', 'Nabatieh' => 'النبطية', 'Jezzine' => 'جزين', 'Marjayoun' => 'مرجعيون',
        'Bint Jbeil' => 'بنت جبيل', 'Hasbaya' => 'حاصبيا', 'Ghazieh' => 'الغازية', 'Zahrani' => 'الزهراني',
    ];

    /** @return list<string> the names in the given language, for a <datalist>. */
    public static function names(string $locale): array
    {
        return $locale === 'ar' ? array_values(self::ALL) : array_keys(self::ALL);
    }
}
