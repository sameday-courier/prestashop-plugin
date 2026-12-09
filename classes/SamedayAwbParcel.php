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

class SamedayAwbParcel extends ObjectModel
{
    const TABLE_NAME = "sameday_awb_parcel";

    /** @var integer */
    public $id;

    public $id_awb;

    /** @var string */
    public $awb_number;

    /** @var int */
    public $position;

    /** @var array */
    public static $definition = array(
        'table'          => self::TABLE_NAME,
        'primary'        => 'id',
        'multilang'      => false,
        'multilang_shop' => false,
        'fields'         => array(
            'id_awb'   => array('type' => self::TYPE_INT, 'required' => true, 'validate' => 'isUnsignedInt'),
            'awb_number' => array('type' => self::TYPE_STRING, 'required' => true, 'validate' => 'isCleanHtml'),
            'position'   => array('type' => self::TYPE_INT, 'required' => true, 'validate' => 'isUnsignedInt'),
        ),
    );

    public static function findParcelsByAwbId($awbId)
    {
        $awbId = (int) $awbId;

        return Db::getInstance()->executeS(
            sprintf(
                "SELECT p.* FROM %s p WHERE p.id_awb = %d",
                _DB_PREFIX_ . self::TABLE_NAME,
                $awbId
            )
        );
    }

    public static function findByAwbNumber($awbNumber)
    {
        $awbNumber = pSQL($awbNumber);

        return Db::getInstance()->getRow(
            sprintf(
                "SELECT p.* FROM %s p WHERE p.awb_number = '%s'",
                _DB_PREFIX_ . self::TABLE_NAME,
                $awbNumber
            )
        );
    }

    public static function getLastPosition($awb)
    {
        $awb = (int) $awb;

        return Db::getInstance()->getValue(
            sprintf(
                "SELECT a.position FROM %s a WHERE a.id_awb = %d ORDER BY a.position DESC",
                _DB_PREFIX_ . self::TABLE_NAME,
                $awb
            )
        );
    }

    public static function deleteAwbParcels($awbId)
    {
        return Db::getInstance()->delete(self::TABLE_NAME, 'id_awb = ' . (int) $awbId);
    }

    public static function updateStatusSync($id, $status)
    {
        return Db::getInstance()->update(
            SamedayAwbParcel::TABLE_NAME,
            array('status_sync' => pSQL(serialize($status), true)),
            'id = ' . (int) $id
        );
    }
}
