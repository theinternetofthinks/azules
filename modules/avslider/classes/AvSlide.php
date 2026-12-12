<?php
/**
 * Diapositiva del carrusel AV Slider.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class AvSlide extends ObjectModel
{
    /** @var int */
    public $id_shop;
    /** @var int */
    public $position;
    /** @var bool */
    public $active = true;
    /** @var string p|h1|h2|h3 */
    public $title_tag = 'h2';
    /** @var string */
    public $image;

    /** @var string|array */
    public $title;
    /** @var string|array */
    public $description;
    /** @var string|array */
    public $legend;
    /** @var string|array */
    public $url;

    public static $definition = [
        'table' => 'avslider_slide',
        'primary' => 'id_avslider_slide',
        'multilang' => true,
        'fields' => [
            'id_shop' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedId', 'required' => true],
            'position' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'title_tag' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 4],
            'image' => ['type' => self::TYPE_STRING, 'validate' => 'isFileName', 'size' => 255],

            'title' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 255],
            'description' => ['type' => self::TYPE_HTML, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 4000],
            'legend' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 255],
            'url' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isUrl', 'size' => 255],
        ],
    ];

    public static function getImageDir()
    {
        return _PS_MODULE_DIR_ . 'avslider/img/slides/';
    }

    public static function getNextPosition($idShop)
    {
        $max = Db::getInstance()->getValue(
            'SELECT MAX(`position`) FROM `' . _DB_PREFIX_ . 'avslider_slide` WHERE `id_shop` = ' . (int) $idShop
        );

        return (int) $max + 1;
    }

    public static function reorderPositions($idShop)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_avslider_slide` FROM `' . _DB_PREFIX_ . 'avslider_slide`
             WHERE `id_shop` = ' . (int) $idShop . ' ORDER BY `position` ASC, `id_avslider_slide` ASC'
        );
        $pos = 1;
        foreach ((array) $rows as $row) {
            Db::getInstance()->update(
                'avslider_slide',
                ['position' => $pos++],
                '`id_avslider_slide` = ' . (int) $row['id_avslider_slide']
            );
        }
    }

    public function delete()
    {
        $image = $this->image;
        $idShop = (int) $this->id_shop;
        $res = parent::delete();

        if ($res && $image) {
            // Solo borramos el fichero si ninguna otra diapositiva lo usa
            $inUse = Db::getInstance()->getValue(
                'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'avslider_slide` WHERE `image` = \'' . pSQL($image) . '\''
            );
            if (!$inUse && file_exists(self::getImageDir() . $image)) {
                @unlink(self::getImageDir() . $image);
            }
        }
        if ($res) {
            self::reorderPositions($idShop);
        }

        return $res;
    }
}
