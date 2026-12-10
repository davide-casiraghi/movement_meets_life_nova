<?php

namespace App\Support\Gestionale;

/**
 * Classification of the Esercizi: Categoria > Sottocategoria > Ambito, from the sheet "Ambiti" of
 * "Patologie trattabili in fisioterapia.xlsx" (given by the physiotherapist, December 2026).
 */
class ExerciseAreas
{
    public const TREE = [
        'Muscoloscheletrico' => [
            'Rachide' => ['Cervicale', 'Toracico', 'Lombare e lombopelvico', 'Deformità'],
            'Arto superiore' => ['Spalla', 'Gomito', 'Polso e mano'],
            'Arto inferiore' => ['Anca', 'Ginocchio', 'Caviglia e piede'],
            'Cranio-mandibolare' => ['ATM', 'Cefalee'],
            'Fratture e traumi' => ['Arto superiore', 'Arto inferiore', 'Rachide e bacino', 'Esiti generali'],
            'Post-chirurgico ortopedico' => ['Protesi articolari', 'Legamenti e tendini', 'Rachide', 'Osteosintesi'],
            'Sport e sovraccarico' => ['Lesioni muscolari', 'Sovraccarico osseo', 'Altro'],
            'Lavoro-correlati' => ['Sovraccarico e postura'],
        ],
        'Reumatologico' => [
            'Malattie infiammatorie' => ['Artriti', 'Connettiviti e miositi'],
            'Malattie non infiammatorie' => ['Osso', 'Tessuto connettivo'],
        ],
        'Neurologico' => [
            'Lesioni acquisite del SNC' => ['Cerebrovascolari', 'Traumatiche', 'Altre'],
            'Malattie neurodegenerative' => ['Disturbi del movimento', 'Demielinizzanti', 'Motoneurone', 'Atassie', 'Demenze'],
            'Sistema nervoso periferico' => ['Polineuropatie', 'Lesioni nervose', 'Sindromi canalicolari'],
            'Malattie neuromuscolari' => ['Miopatie', 'Giunzione neuromuscolare', 'Motoneurone'],
            'Disturbi vestibolari' => ['Periferici', 'Centrali e funzionali'],
            'Dolore e disturbi funzionali' => ['Dolore neuropatico', 'Disturbi funzionali'],
        ],
        'Cardiorespiratorio' => [
            'Respiratorio' => ['Malattie ostruttive', 'Malattie restrittive', 'Acuto e terapia intensiva', 'Post-chirurgico', 'Altro'],
            'Cardiologico' => ['Cardiopatia ischemica', 'Scompenso', 'Cardiochirurgia', 'Fattori di rischio'],
            'Vascolare e linfatico' => ['Arterioso', 'Venoso', 'Linfatico'],
        ],
        'Pavimento pelvico' => [
            'Disfunzioni urinarie' => ['Incontinenza', 'Neurologica'],
            'Disfunzioni ano-rettali' => ['Continenza', 'Evacuazione', 'Post-chirurgico'],
            'Ginecologico' => ['Statica pelvica', 'Dolore e sessualità'],
            'Gravidanza e post-partum' => ['Gravidanza', 'Post-partum'],
            'Maschile' => ['Dolore e sessualità'],
        ],
        'Pediatrico' => [
            'Neurosviluppo' => ['Neuromotorio', 'Altre condizioni'],
            'Ortopedico' => ['Neonatale e prima infanzia', 'Età scolare e adolescenza'],
            'Neuromuscolare e genetico' => ['Malattie neuromuscolari', 'Malattie scheletriche'],
            'Reumatologico' => ['Artriti'],
            'Respiratorio' => ['Malattie croniche'],
        ],
        'Geriatrico' => [
            'Sindromi geriatriche' => ['Equilibrio e cadute', 'Muscolo e funzione', 'Post-acuto'],
        ],
        'Oncologico' => [
            'Esiti dei trattamenti' => ['Chirurgia', 'Chemioterapia e radioterapia'],
            'Complicanze' => ['Linfatiche', 'Scheletriche e neurologiche'],
            'Cure palliative' => ['Sintomi e funzione'],
        ],
        'Amputazioni e protesi' => [
            'Arto inferiore' => ['Livello di amputazione'],
            'Arto superiore' => ['Livello di amputazione'],
            'Complicanze' => ['Moncone'],
        ],
        'Dolore persistente' => [
            'Dolore cronico primario' => ['Muscoloscheletrico', 'Diffuso', 'Regionale'],
            'Meccanismi' => ['Nociplastico'],
        ],
        'Cute e tessuti molli' => [
            'Ustioni' => ['Esiti'],
            'Cicatrici' => ['Post-chirurgiche', 'Patologiche'],
            'Lesioni da pressione' => ['Prevenzione'],
        ],
        'Malattie croniche e metaboliche' => [
            'Metaboliche' => ['Esercizio terapeutico'],
            'Renali' => ['Esercizio terapeutico'],
            'Ematologiche' => ['Articolari'],
            'Altre' => ['Esercizio terapeutico', 'Gestione dell\'energia'],
        ],
        'Salute mentale' => [
            'Esercizio terapeutico' => ['Trattamento complementare'],
        ],
    ];

    /** @return array<string, string> */
    public static function categories(): array
    {
        return self::options(array_keys(self::TREE));
    }

    /** @return array<string, string> */
    public static function subcategories(?string $category): array
    {
        return self::options(array_keys(self::TREE[$category] ?? []));
    }

    /** @return array<string, string> */
    public static function areas(?string $category, ?string $subcategory): array
    {
        return self::options(self::TREE[$category][$subcategory] ?? []);
    }

    /** Whether the three levels are a path of the tree (the lower ones can be empty). */
    public static function isValid(?string $category, ?string $subcategory = null, ?string $area = null): bool
    {
        if (blank($category)) {
            return blank($subcategory) && blank($area);
        }
        if (! isset(self::TREE[$category])) {
            return false;
        }
        if (blank($subcategory)) {
            return blank($area);
        }
        if (! isset(self::TREE[$category][$subcategory])) {
            return false;
        }

        return blank($area) || in_array($area, self::TREE[$category][$subcategory], true);
    }

    private static function options(array $values): array
    {
        return array_combine($values, $values) ?: [];
    }
}
