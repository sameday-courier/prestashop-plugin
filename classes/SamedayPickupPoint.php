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

class SamedayPickupPoint extends ObjectModel
{
    const TABLE_NAME = "sameday_pickup_points";

    /** @var integer */
    public $id;

    /** @var integer */
    public $id_pickup_point;

    /** @var string */
    public $sameday_alias;

    /** @var string */
    public $county;

    /** @var string */
    public $city;

    /** @var string */
    public $address;

    /** @var int */
    public $is_default;

    /** @var int */
    public $live_mode = 0;

    /** @var array */
    public static $definition = array(
        'table'          => self::TABLE_NAME,
        'primary'        => 'id',
        'multilang'      => false,
        'multilang_shop' => false,
        'fields'         => array(
            'id_pickup_point' => array('type' => self::TYPE_INT, 'required' => true, 'validate' => 'isUnsignedInt'),
            'sameday_alias'   => array('type' => self::TYPE_STRING, 'required' => true, 'validate' => 'isCleanHtml'),
            'county'          => array('type' => self::TYPE_STRING, 'required' => true, 'validate' => 'isCleanHtml'),
            'city'            => array('type' => self::TYPE_STRING, 'required' => true, 'validate' => 'isCleanHtml'),
            'address'         => array('type' => self::TYPE_STRING, 'required' => true, 'validate' => 'isCleanHtml'),
            'is_default'      => array('type' => self::TYPE_BOOL, 'required' => false, 'validate' => 'isBool'),
            'live_mode'       => array('type' => self::TYPE_BOOL, 'required' => false, 'validate' => 'isBool'),
        ),
    );

    private static function getLiveMode(): int
    {
        return (int) Configuration::get('SAMEDAY_LIVE_MODE', 0);
    }

    public static function getDefaultPickupPoint()
    {
        return Db::getInstance()->getRow(
            sprintf(
                "SELECT s.* FROM %s s WHERE s.live_mode = %d AND s.is_default = 1",
                _DB_PREFIX_ . self::TABLE_NAME,
                self::getLiveMode()
            )
        );
    }

    /**
     * Default pickup point for AWB generation, with fallback to the first imported point.
     *
     * @return array|false
     */
    public static function resolveForAwb()
    {
        $default = self::getDefaultPickupPoint();
        if (is_array($default) && !empty($default['id_pickup_point'])) {
            return $default;
        }

        $pickupPoints = self::getPickupPoints();
        if (!is_array($pickupPoints) || $pickupPoints === []) {
            return false;
        }

        foreach ($pickupPoints as $pickupPoint) {
            if (!empty($pickupPoint['id_pickup_point'])) {
                return $pickupPoint;
            }
        }

        return false;
    }

    public static function getPickupPoints()
    {
        return Db::getInstance()->executeS(
            sprintf(
                "SELECT * FROM %s WHERE live_mode = %d",
                _DB_PREFIX_ . self::TABLE_NAME,
                self::getLiveMode()
            )
        );
    }

    public static function findBySamedayId($id)
    {
        $id = (int) $id;

        return Db::getInstance()->getRow(
            sprintf(
                "SELECT s.* FROM %s s WHERE s.live_mode = %d AND s.id_pickup_point = %d",
                _DB_PREFIX_ . self::TABLE_NAME,
                self::getLiveMode(),
                $id
            )
        );
    }
}
