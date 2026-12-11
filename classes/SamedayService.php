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
 * Class SamedayService
 */
class SamedayService extends ObjectModel
{
    const TABLE_NAME = "sameday_services";

    /** @var integer */
    public $id;

    /** @var integer */
    public $id_service;

    /** @var string */
    public $name;

    /** @var string */
    public $code;

    /** @var float */
    public $price = 0;

    /** @var bool */
    public $free_delivery = false;

    /** @var float */
    public $free_shipping_threshold = 0;

    /** @var integer */
    public $delivery_type;

    /** @var string */
    public $delivery_type_name;

    /** @var int */
    public $id_carrier;

    /** @var int */
    public $status = 0;

    /** @var int */
    public $disabled = 0;

    /** @var bool */
    public $live_mode = false;

    /** @var string */
    public $service_optional_taxes;

    /** @var array */
    public static $definition = array(
        'table'          => self::TABLE_NAME,
        'primary'        => 'id',
        'multilang'      => false,
        'multilang_shop' => false,
        'fields'         => array(
            'id_service'              => array(
                'type' => self::TYPE_INT, 'required' => true, 'validate' => 'isUnsignedInt'
            ),
            'name'                    => array(
                'type' => self::TYPE_STRING, 'required' => true, 'validate' => 'isCleanHtml'
            ),
            'code'                    => array(
                'type' => self::TYPE_STRING, 'required' => true, 'validate' => 'isCleanHtml'
            ),
            'price'                   => array(
                'type' => self::TYPE_FLOAT, 'required' => true, 'validate' => 'isUnsignedFloat'
            ),
            'free_delivery'           => array(
                'type' => self::TYPE_INT, 'required' => false
            ),
            'free_shipping_threshold' => array(
                'type' => self::TYPE_FLOAT, 'validate' => 'isUnsignedFloat'
            ),
            'delivery_type'           => array(
                'type' => self::TYPE_INT, 'required' => true, 'validate' => 'isUnsignedInt'
            ),
            'delivery_type_name'      => array(
                'type' => self::TYPE_STRING, 'required' => true, 'validate' => 'isCleanHtml'
            ),
            'id_carrier'              => array(
                'type' => self::TYPE_INT, 'required' => false, 'validate' => 'isUnsignedInt'
            ),
            'status'                  => array(
                'type' => self::TYPE_INT, 'validate' => 'isUnsignedInt', 'required' => true
            ),
            'disabled'                => array(
                'type' => self::TYPE_INT, 'validate' => 'isUnsignedInt', 'required' => false
            ),
            'live_mode'               => array(
                'type' => self::TYPE_INT, 'validate' => 'isUnsignedInt', 'required' => true
            ),
            'service_optional_taxes'  => array(
                'type' => self::TYPE_STRING, 'required' => false
            ),
        ),
    );

    /**
     * @return int
     */
    private static function getLiveMode(): int
    {
        return (int) Configuration::get('SAMEDAY_LIVE_MODE', 0);
    }

    public static function getServices($activeOnly = false, $limit = 0)
    {
        $query = sprintf(
            "SELECT * FROM %s WHERE `live_mode` = %d AND `status` = 1",
            _DB_PREFIX_ . self::TABLE_NAME,
            self::getLiveMode()
        );

        if ($activeOnly) {
            $query .= ' AND `disabled` = 0';
        }

        if ($limit) {
            $query .= ' LIMIT ' . (int) $limit;
        }

        return Db::getInstance()->executeS($query);
    }

    public static function getAllServices()
    {
        return Db::getInstance()->executeS(
            sprintf(
                "SELECT * FROM %s WHERE live_mode=%d",
                _DB_PREFIX_ . self::TABLE_NAME,
                self::getLiveMode()
            )
        );
    }

    /**
     * @return array
     */
    public static function getServicesToDisplay(): array
    {
        $services = self::getAllServices();

        $oohService = array_values(array_filter(
            $services,
            static function (array $service) {
                return $service['code'] === SamedayConstants::LOCKER_NEXT_DAY_CODE;
            },
            true
        ))[0] ?? null;

        $generalHelper = new SamedayGeneralHelper();

        if (null !== $oohService) {
            $oohService['name'] = SamedayConstants::OOH_SERVICES_LABELS[$generalHelper->getHostCountry()];
            $oohService['code'] = SamedayConstants::OOH_SERVICE;

            $services = array_merge([$oohService], $services);
        }

        return array_filter($services, static function($service) use ($generalHelper) {
            return
                !$generalHelper->isOohDeliveryOption($service['code'])
                && !$generalHelper->isNotInUseService($service['code'])
            ;
        });
    }

    /**
     * @return array
     */
    public static function getEnabledServices(): array
    {
        return array_filter(
            self::getServicesToDisplay(),
            static function ($service) {
                return true === (bool) $service['status'];
            }
        );
    }

    /**
     * @param $code
     * @param $optionalTaxes
     * @param $id
     *
     * @return bool
     */
    public static function updateService($code, $optionalTaxes, $id): bool
    {
        return Db::getInstance()->update(
            self::TABLE_NAME,
            array(
                'disabled' => 0,
                'code' => pSQL((string) $code),
                'service_optional_taxes' => pSQL((string) $optionalTaxes, true)
            ),
            'id =' . (int) $id
        );
    }

    /**
     * @param array $service
     *
     * @return bool
     */
    public static function updateServiceStatus(array $service): bool
    {
        return Db::getInstance()->update(
            self::TABLE_NAME,
            array(
                'status' => (int) $service['status'],
            ),
            'id =' . (int) $service['id']
        );
    }

    /**
     * @param $id
     *
     * @return bool
     */
    public static function deleteService($id): bool
    {
        return Db::getInstance()->delete(
            self::TABLE_NAME,
            'id = ' . (int) $id
        );
    }

    /**
     * @return bool
     */
    public static function deactivateAllServices(): bool
    {
        return Db::getInstance()->update(
            self::TABLE_NAME,
            array('disabled' => 1),
            'live_mode = ' . self::getLiveMode()
        );
    }

    /**
     * @param $code
     *
     * @return array|bool|object|null
     */
    public static function findByCode($code)
    {
        $code = pSQL($code);

        return Db::getInstance()->getRow(
            sprintf(
                "SELECT s.* FROM %s s WHERE s.code = '%s' AND s.live_mode = %d",
                _DB_PREFIX_ . self::TABLE_NAME,
                $code,
                self::getLiveMode()
            )
        );
    }

    /**
     * @param $id_service
     * @param $id_carrier
     *
     * @return bool
     */
    public static function updateCarrierId($id_service, $id_carrier): bool
    {
        return Db::getInstance()->update(
            self::TABLE_NAME,
            [
                'id_carrier' => (int) $id_carrier,
            ]
            ,
            'id = ' . (int) $id_service
        );
    }

    /**
     * @param $id_carrier
     *
     * @return array|bool|object|null
     */
    public static function findByCarrierId($id_carrier)
    {
        $id_carrier = (int) $id_carrier;

        return Db::getInstance()->getRow(
            sprintf(
                "SELECT s.* FROM %s s WHERE s.live_mode = %d AND s.id_carrier = %d",
                _DB_PREFIX_ . self::TABLE_NAME,
                self::getLiveMode(),
                $id_carrier
            )
        );
    }

    /**
     * @param $id_service
     *
     * @return array|bool|object|null
     */
    public static function findByIdService($id_service)
    {
        $id_service = (int) $id_service;

        return Db::getInstance()->getRow(
            sprintf(
                "SELECT s.* FROM %s s WHERE s.live_mode = %d AND s.id_service = %d",
                _DB_PREFIX_ . self::TABLE_NAME,
                self::getLiveMode(),
                $id_service
            )
        );
    }
}
