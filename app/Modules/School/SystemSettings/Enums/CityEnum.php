<?php

namespace App\Modules\School\SystemSettings\Enums;

enum CityEnum: string
{
    // South-West
    case LAGOS           = 'Lagos';
    case IKEJA           = 'Ikeja';
    case IKORODU         = 'Ikorodu';
    case IBADAN          = 'Ibadan';
    case OGBOMOSHO       = 'Ogbomosho';
    case OYO             = 'Oyo';
    case IWO             = 'Iwo';
    case EDE             = 'Ede';
    case ILE_IFE         = 'Ile-Ife';
    case ILESA           = 'Ilesa';
    case OSOGBO          = 'Osogbo';
    case ABEOKUTA        = 'Abeokuta';
    case IJEBU_ODE       = 'Ijebu-Ode';
    case SHAGAMU         = 'Shagamu';
    case AKURE           = 'Akure';
    case ONDO            = 'Ondo';
    case OWO             = 'Owo';
    case OKITIPUPA       = 'Okitipupa';
    case IKARE           = 'Ikare';
    case ADO_EKITI       = 'Ado-Ekiti';
    case EFON_ALAAYE     = 'Efon-Alaaye';

    // South-South
    case PORT_HARCOURT   = 'Port Harcourt';
    case WARRI           = 'Warri';
    case EFFURUN         = 'Effurun';
    case SAPELE          = 'Sapele';
    case UGHELLI         = 'Ughelli';
    case AGBOR           = 'Agbor';
    case ASABA           = 'Asaba';
    case BENIN_CITY      = 'Benin City';
    case CALABAR         = 'Calabar';
    case UYO             = 'Uyo';
    case IKOT_EKPENE     = 'Ikot Ekpene';
    case EKET            = 'Eket';
    case ORON            = 'Oron';
    case ABAK            = 'Abak';
    case IKOT_ABASI      = 'Ikot Abasi';
    case YENAGOA         = 'Yenagoa';
    case AHOADA          = 'Ahoada';
    case BONNY           = 'Bonny';
    case DEGEMA          = 'Degema';
    case OKENE           = 'Okene';
    case IDAH            = 'Idah';
    case LOKOJA          = 'Lokoja';
    case KABBA           = 'Kabba';

    // South-East
    case ONITSHA         = 'Onitsha';
    case NNEWI           = 'Nnewi';
    case AWKA            = 'Awka';
    case IHIALA          = 'Ihiala';
    case NKPOR           = 'Nkpor';
    case OWERRI          = 'Owerri';
    case ORLU            = 'Orlu';
    case OKIGWE          = 'Okigwe';
    case OGUTA           = 'Oguta';
    case ABA             = 'Aba';
    case UMUAHIA         = 'Umuahia';
    case ENUGU           = 'Enugu';
    case NSUKKA          = 'Nsukka';
    case AWGU            = 'Awgu';
    case ABAKALIKI       = 'Abakaliki';
    case AFIKPO          = 'Afikpo';

    // North-Central
    case ABUJA           = 'Abuja';
    case MINNA           = 'Minna';
    case BIDA            = 'Bida';
    case SULEJA          = 'Suleja';
    case LAFIA           = 'Lafia';
    case KEFFI           = 'Keffi';
    case MAKURDI         = 'Makurdi';
    case GBOKO           = 'Gboko';
    case OTUKPO          = 'Otukpo';
    case KATSINA_ALA     = 'Katsina-Ala';
    case ILORIN          = 'Ilorin';
    case OFFA            = 'Offa';
    case OGOJA           = 'Ogoja';
    case IKOM            = 'Ikom';
    case JOS             = 'Jos';
    case BUKURU          = 'Bukuru';
    case SHENDAM         = 'Shendam';

    // North-West
    case KANO            = 'Kano';
    case KADUNA          = 'Kaduna';
    case ZARIA           = 'Zaria';
    case KAFANCHAN       = 'Kafanchan';
    case SOKOTO          = 'Sokoto';
    case TAMBUWAL        = 'Tambuwal';
    case KATSINA         = 'Katsina';
    case DAURA           = 'Daura';
    case FUNTUA          = 'Funtua';
    case MALUMFASHI      = 'Malumfashi';
    case GUSAU           = 'Gusau';
    case KAURA_NAMODA    = 'Kaura Namoda';
    case BIRNIN_KEBBI    = 'Birnin Kebbi';
    case JEGA            = 'Jega';
    case ARGUNGU         = 'Argungu';
    case DUTSE           = 'Dutse';
    case HADEJIA         = 'Hadejia';
    case GUMEL           = 'Gumel';

    // North-East
    case MAIDUGURI       = 'Maiduguri';
    case BIU             = 'Biu';
    case YOLA            = 'Yola';
    case JIMETA          = 'Jimeta';
    case NUMAN           = 'Numan';
    case JALINGO         = 'Jalingo';
    case WUKARI          = 'Wukari';
    case BAUCHI          = 'Bauchi';
    case AZARE           = 'Azare';
    case GOMBE           = 'Gombe';
    case DAMATURU        = 'Damaturu';
    case POTISKUM        = 'Potiskum';
    case GASHUA          = 'Gashua';

    /**
     * Return a formatted label (alias for the value).
     */
    public function label(): string
    {
        return $this->value;
    }

    /**
     * All city names as a plain array.
     *
     * @return string[]
     */
    public static function names(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Return cases grouped by geopolitical zone.
     *
     * @return array<string, self[]>
     */
    public static function byZone(): array
    {
        return [
            'South-West'   => [
                self::LAGOS, self::IKEJA, self::IKORODU,
                self::IBADAN, self::OGBOMOSHO, self::OYO, self::IWO, self::EDE,
                self::ILE_IFE, self::ILESA, self::OSOGBO,
                self::ABEOKUTA, self::IJEBU_ODE, self::SHAGAMU,
                self::AKURE, self::ONDO, self::OWO, self::OKITIPUPA, self::IKARE,
                self::ADO_EKITI, self::EFON_ALAAYE,
            ],
            'South-South'  => [
                self::PORT_HARCOURT, self::WARRI, self::EFFURUN, self::SAPELE,
                self::UGHELLI, self::AGBOR, self::ASABA, self::BENIN_CITY,
                self::CALABAR, self::UYO, self::IKOT_EKPENE, self::EKET,
                self::ORON, self::ABAK, self::IKOT_ABASI,
                self::YENAGOA, self::AHOADA, self::BONNY, self::DEGEMA,
                self::OKENE, self::IDAH, self::LOKOJA, self::KABBA,
            ],
            'South-East'   => [
                self::ONITSHA, self::NNEWI, self::AWKA, self::IHIALA, self::NKPOR,
                self::OWERRI, self::ORLU, self::OKIGWE, self::OGUTA,
                self::ABA, self::UMUAHIA,
                self::ENUGU, self::NSUKKA, self::AWGU,
                self::ABAKALIKI, self::AFIKPO,
            ],
            'North-Central' => [
                self::ABUJA, self::MINNA, self::BIDA, self::SULEJA,
                self::LAFIA, self::KEFFI,
                self::MAKURDI, self::GBOKO, self::OTUKPO, self::KATSINA_ALA,
                self::ILORIN, self::OFFA,
                self::OGOJA, self::IKOM,
                self::JOS, self::BUKURU, self::SHENDAM,
            ],
            'North-West'   => [
                self::KANO, self::KADUNA, self::ZARIA, self::KAFANCHAN,
                self::SOKOTO, self::TAMBUWAL,
                self::KATSINA, self::DAURA, self::FUNTUA, self::MALUMFASHI,
                self::GUSAU, self::KAURA_NAMODA,
                self::BIRNIN_KEBBI, self::JEGA, self::ARGUNGU,
                self::DUTSE, self::HADEJIA, self::GUMEL,
            ],
            'North-East'   => [
                self::MAIDUGURI, self::BIU,
                self::YOLA, self::JIMETA, self::NUMAN,
                self::JALINGO, self::WUKARI,
                self::BAUCHI, self::AZARE,
                self::GOMBE,
                self::DAMATURU, self::POTISKUM, self::GASHUA,
            ],
        ];
    }
}
