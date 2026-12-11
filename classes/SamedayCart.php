<?php

class SamedayCart extends CartCore
{
    /** @var string */
    public $sameday_locker;

    public function __construct($id = null, $idLang = null)
    {
        parent::__construct($id, $idLang);

        self::$definition['fields']['sameday_locker'] = [
            'type' => self::TYPE_STRING,
            'required' => false,
            'validate' => 'isCleanHtml'
        ];
    }

    /**
     * Persist only the locker column via PrestaShop Db::update (values are escaped).
     *
     * @param bool $null_values
     * @param bool $auto_date
     *
     * @return bool
     */
    public function save($null_values = false, $auto_date = true): bool
    {
        if (!(int) $this->id) {
            return false;
        }

        return Db::getInstance()->update(
            self::$definition['table'],
            [
                'sameday_locker' => pSQL($this->sameday_locker, true),
            ],
            'id_cart = ' . (int) $this->id
        );
    }
}
