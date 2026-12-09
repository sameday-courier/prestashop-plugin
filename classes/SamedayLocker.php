<?php
/**
 * 2007-2020 PrestaShop
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade PrestaShop to newer
 * versions in the future. If you wish to customize PrestaShop for your
 * needs please refer to http://www.prestashop.com for more information.
 *
 * @author    PrestaShop SA <contact@prestashop.com>
 * @copyright 2007-2020 PrestaShop SA
 * @license   http://addons.prestashop.com/en/content/12-terms-and-conditions-of-use
 * International Registered Trademark & Property of PrestaShop SA
 */

/**
 * Class SamedayLocker
 */
class SamedayLocker extends ObjectModel
{
    const TABLE_NAME = 'sameday_lockers';

    /** @var integer */
    public $id;

    /** @var integer */
    public $id_locker;

    /** @var string */
    public $name;

    /** @var string */
    public $county;

    /** @var string */
    public $city;

    /** @var string */
    public $address;

    /** @var string */
    public $postal_code;

    /** @var string */
    public $lat;

    /** @var string */
    public $long;

    /** @var int */
    public $live_mode;

    /** @var array */
    public static $definition = array(
        'table' => self::TABLE_NAME,
        'primary' => 'id',
        'multilang' => false,
        'multilang_shop' => false,
        'fields' => array(
            'id_locker' => array('type' => self::TYPE_INT, 'required' => true, 'validate' => 'isUnsignedInt'),
            'name' => array('type' => self::TYPE_STRING, 'required' => true, 'validate' => 'isCleanHtml'),
            'county' => array('type' => self::TYPE_STRING, 'required' => true, 'validate' => 'isCleanHtml'),
            'city' => array('type' => self::TYPE_STRING, 'required' => true, 'validate' => 'isCleanHtml'),
            'address' => array('type' => self::TYPE_STRING, 'required' => true, 'validate' => 'isCleanHtml'),
            'postal_code' => array('type' => self::TYPE_STRING, 'required' => false, 'validate' => 'isCleanHtml'),
            'lat' => array('type' => self::TYPE_STRING, 'required' => false, 'validate' => 'isCleanHtml'),
            'long' => array('type' => self::TYPE_STRING, 'required' => false, 'validate' => 'isCleanHtml'),
            'live_mode' => array('type' => self::TYPE_BOOL, 'required' => false, 'validate' => 'isBool'),
        ),
    );

    /**
     * @return int
     */
    private static function getLiveMode(): int
    {
        return (int) Configuration::get('SAMEDAY_LIVE_MODE', 0);
    }

    /**
     * @return array|bool|mysqli_result|PDOStatement|resource|null
     */
    public static function getLockers()
    {
        return Db::getInstance()->executeS(
            sprintf(
                "SELECT * FROM %s WHERE live_mode = %d",
                _DB_PREFIX_ . self::TABLE_NAME,
                self::getLiveMode()
            )
        );
    }

    /**
     * @param $id
     * @return array|bool|object|null
     */
    public static function findBySamedayId($id)
    {
        $id = (int) $id;

        return Db::getInstance()->getRow(
            sprintf(
                "SELECT s.* FROM %s s WHERE s.live_mode = %d AND s.id_locker = %d",
                _DB_PREFIX_ . self::TABLE_NAME,
                self::getLiveMode(),
                $id
            )
        );
    }
}
