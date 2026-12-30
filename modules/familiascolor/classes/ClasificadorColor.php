<?php
/**
 * Clasifica el nombre de un color ("312 Negro", "Marino/Naranja", "BK (black)"...)
 * en una o varias familias. No depende de PrestaShop: se puede probar suelto.
 */
class ClasificadorColor
{
    /** slug => nombre que verá el cliente en el filtro (en este orden) */
    const FAMILIAS = [
        'negro' => 'Negro',
        'blanco' => 'Blanco',
        'gris' => 'Gris',
        'marino' => 'Azul marino',
        'azul' => 'Azul',
        'celeste' => 'Celeste',
        'turquesa' => 'Turquesa',
        'verde' => 'Verde',
        'rojo' => 'Rojo',
        'granate' => 'Granate',
        'rosa' => 'Rosa',
        'morado' => 'Morado',
        'naranja' => 'Naranja',
        'amarillo' => 'Amarillo',
        'beige' => 'Beige',
        'marron' => 'Marrón',
        'fluor' => 'Flúor',
        'estampado' => 'Estampado',
    ];

    /**
     * Palabras o expresiones que definen el color. Las largas se buscan antes que
     * las cortas, así "azul marino" gana a "azul". En minúsculas y sin tildes.
     */
    const FUERTES = [
        'negro' => 'negro|negra|nero|negros|negras|black|bk|ebano',
        'blanco' => 'blanco|blanca|blancos|white|wh|whw|off white|blanco natural|blanco vintage|blanco optico|optico blanco',
        'gris' => 'gris|grises|grey|gray|carbogrey|antracita|marengo|plomo|plata|plateado|silver|sl|zinc|zc|grafito|gm|dg|dgm|gris perla|gris plata|gris piedra|gris hielo|gris topo|gris pardo|azul ceniza|azul grisaceo|carbon|ash',
        'marino' => 'marino|navy|ny|nyw|db|dark blue|deep navy|azul marino|azul navy|french marino|azul oscuro|azul noche|noche|marino oscuro|azul marino oscuro',
        'azul' => 'azul|azules|blue|blu|royal|royal blue|rb|azul royal|azul real|azulina|azafata|azul azafata|azul electrico|azulon|indigo|zafiro|ultramar|ultramarino|azul ultramar|oceano|azul oceano|danubio|azul petroleo|ducados|azul luz de luna|azul tormenta|azul zen|cian|denim azul|denim blue|dnv',
        'celeste' => 'celeste|azul celeste|azul claro|azul cielo|cielo|cielo claro|celeste bahia|sky blue|sky|sk|skw|artic blue|azul lab|azul hielo',
        'turquesa' => 'turquesa|turquoise|turchese|lagoon|agua marina|aguamarina|aqua|aq|azul caribe|atoll|turquesa claro',
        'verde' => 'verde|verdes|green|verdementa|verde agua|verde petroleo|menta|mint|mint green|mgw|bottle green|bg|gr|kelly|kely|pistacho|lima|lime|lm|lmf|oliva|yellow green|verde lima|verde menta|verde caqui|verde kaki|khaki green|army|dark army|sage|spruce|tilo|alcachofa|verde militar|verde topo|verde oliva|verde bosque|verde caza|verde coral',
        'rojo' => 'rojo|roja|rosso|rojas|red|rd|grosella|cereza|tomato|rojo coral|rojo ciruela|rojo baya|rojo vivo|ca',
        'granate' => 'granate|burdeos|burgundy|bu|bordeaux|borgona|vino|wine|marsala',
        'rosa' => 'rosa|rosas|pink|pk|fucsia|fuchsia|fuscia|fuf|frambuesa|raspberry|rp|buganvilla|roseton|magenta|salmon|azul fresa|rosa fresa|rosa orquidea|rosa magenta|rosa palido|pale rose|chicle',
        'morado' => 'morado|morada|malva|lila|lilla|lavanda|violeta|purpura|purple|berenjena|uva|nazareno',
        'naranja' => 'naranja|orange|or|mandarina|melocoton|peach|terracota|naranja tostado|calabaza',
        'amarillo' => 'amarillo|amarilla|yellow|mustard|mostaza|albero|dorado|oro|gold|girasol|limon|amarillo curry',
        'beige' => 'beige|crudo|crema|marfil|arena|sand|dark beige|beige arena|nude|lime stone|ls|vainilla|camel claro|light khaki',
        'marron' => 'marron|marrones|brown|brw|chocolate|camel|kamel|cacao|avellana|cobre|caramelo|vison|cuero|teja|ante marron|marron tostado',
        'fluor' => 'av|fluor|fluo|fluorescente|fluorecente|neon',
        'estampado' => 'estampado|estampada|estampados|flores|flor|rayas|raya|cuadro|cuadros|rombos|lunares|puntillos|dibujos|camuflaje|camouflage|camo|arcoiris|multicolor|spotted|corazones|corazon|engranaje|skulls|calaveras|puppies|love|hearts|smile|emoji|dino|animales|animals|toile|toul|liberty|gales|tartan|stripe|pop art|pop flower|graphic|fantasy|flames|owls|dogs|cats|colores|colorido|mariposas|astronauta|tucanes|tulipanes|pisadas|huellas|lazo|teckel|peces|tiburon|quadretti|scacchi|ying yang|geko|stars|vortice|bon bon|ice cream|hibiscus|ibicus|daisy|doctor|enfermera|medicos|dental|dentik|neuronal|crayon|comic|alfabeto|gatos|conejo|dinosaurios|monstruos|munecas|ositos|muelas|tortuga|zoo|tijera|huesos|lunares|puntos|lazos|flowers',
    ];

    /**
     * Matices: solo cuentan si en ese trozo del nombre no hay ya un color claro.
     * "Vaquero" es Azul, pero "Negro denim" es solo Negro.
     */
    const DEBILES = [
        'azul' => 'denim|vaquero|vaqueros|tejano|jean|jeans|petroleo',
        'gris' => 'vigore|melange|heather|hielo|ceniza|perla',
        'beige' => 'natural|hueso|piedra|stone|piel|caqui|kaki|khaki',
        'marron' => 'tostado|madera|topo',
        'naranja' => 'coral',
        'verde' => 'bosque|opalo',
        'rojo' => 'fresa',
        'celeste' => 'artic',
        'amarillo' => 'golden',
    ];

    /** Interpretables: se clasifican, pero se marcan para que alguien lo confirme. */
    const DUDOSAS = 'caqui|kaki|khaki|coral|opalo|artic|fresa|teja|ca|or|petroleo|natural|tostado|carbon|ash|noche|solar|cereza|ebano|topo|vison';

    private static $indice;

    /** Clave para comparar nombres: "Azul  Marino " y "AZUL MARINO" son el mismo color. */
    public static function normalizar($nombre)
    {
        $s = mb_strtolower(trim((string) $nombre), 'UTF-8');
        $s = strtr($s, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
            'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u',
        ]);

        return preg_replace('/\s+/u', ' ', $s);
    }

    /**
     * @return array{familias: string[], dudoso: bool}
     */
    public static function clasificar($nombre)
    {
        $s = self::normalizar($nombre);
        // "a.v." / "a.v" => "av" antes de trocear
        $s = preg_replace('/\ba\.\s?v\b\.?/u', 'av', $s);

        $encontradas = [];
        $dudoso = false;

        foreach (preg_split('~[/+|]|\s-\s|\s(?:y|con|vivo|vivos)\s~u', $s) as $trozo) {
            $trozo = ' ' . trim(preg_replace('/[^a-z0-9]+/', ' ', $trozo)) . ' ';
            $deColor = false;

            foreach (self::indice()['fuertes'] as $expresion => $familia) {
                if (strpos($trozo, ' ' . $expresion . ' ') === false) {
                    continue;
                }
                $trozo = str_replace(' ' . $expresion . ' ', ' # ', $trozo);
                $encontradas[$familia] = true;
                $deColor = $deColor || !in_array($familia, ['fluor', 'estampado'], true);
                $dudoso = $dudoso || isset(self::indice()['dudosas'][$expresion]);
            }

            if ($deColor) {
                continue;
            }
            foreach (self::indice()['debiles'] as $expresion => $familia) {
                if (strpos($trozo, ' ' . $expresion . ' ') !== false) {
                    $encontradas[$familia] = true;
                    $dudoso = $dudoso || isset(self::indice()['dudosas'][$expresion]);
                }
            }
        }

        // Referencia de estampado sin color: "2875 Guante", "C/2849 Médico", "33A - Dino"
        if (!$encontradas && preg_match('~^(?:c ?/ ?)?(?:\d{4,8}|\d{2,3} ?-?[a-z])\s*-?\s*[a-z]{3,}~', $s)) {
            $encontradas['estampado'] = true;
            $dudoso = true;
        }

        return [
            'familias' => array_values(array_intersect(array_keys(self::FAMILIAS), array_keys($encontradas))),
            'dudoso' => $dudoso,
        ];
    }

    private static function indice()
    {
        if (self::$indice === null) {
            self::$indice = [
                'fuertes' => self::aplanar(self::FUERTES),
                'debiles' => self::aplanar(self::DEBILES),
                'dudosas' => array_flip(explode('|', self::DUDOSAS)),
            ];
        }

        return self::$indice;
    }

    private static function aplanar(array $porFamilia)
    {
        $lista = [];
        foreach ($porFamilia as $familia => $expresiones) {
            foreach (explode('|', $expresiones) as $expresion) {
                $lista[$expresion] = $familia;
            }
        }
        uksort($lista, function ($a, $b) {
            return strlen($b) - strlen($a) ?: strcmp($a, $b);
        });

        return $lista;
    }
}
