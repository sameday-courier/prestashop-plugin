<?php

class SamedayHelperListPagination
{
    const DEFAULT_LIMIT = 50;

    /** @var int[] */
    public static $options = array(20, 50, 100, 300);

    /**
     * @param string $listId
     * @param Context|null $context
     * @param int $defaultLimit
     *
     * @return array{limit:int,page:int,offset:int,order_by:string,order_way:string}
     */
    public static function resolveState($listId, $context = null, $defaultLimit = self::DEFAULT_LIMIT)
    {
        if (null === $context) {
            $context = Context::getContext();
        }

        $cookieKey = $listId . '_pagination';
        $limit = (int) Tools::getValue(
            $cookieKey,
            (null !== $context && isset($context->cookie->{$cookieKey}))
                ? $context->cookie->{$cookieKey}
                : $defaultLimit
        );
        if (!in_array($limit, self::$options, true)) {
            $limit = (int) $defaultLimit;
        }

        $page = (int) Tools::getValue('submitFilter' . $listId);
        if ($page < 1) {
            $page = 1;
        }

        return array(
            'limit' => $limit,
            'page' => $page,
            'offset' => ($page - 1) * $limit,
            'order_by' => (string) Tools::getValue($listId . 'Orderby', 'id'),
            'order_way' => (string) Tools::getValue($listId . 'Orderway', 'ASC'),
        );
    }

    /**
     * @param array $state
     * @param int $listTotal
     *
     * @return array
     */
    public static function normalizeState(array $state, $listTotal)
    {
        $limit = max(1, (int) $state['limit']);
        $listTotal = max(0, (int) $listTotal);
        $maxPage = max(1, (int) ceil($listTotal / $limit));
        $page = (int) $state['page'];
        if ($page > $maxPage) {
            $page = $maxPage;
        }
        if ($page < 1) {
            $page = 1;
        }

        $state['limit'] = $limit;
        $state['page'] = $page;
        $state['offset'] = ($page - 1) * $limit;

        return $state;
    }

    /**
     * @param string $table
     * @param int $liveMode
     *
     * @return int
     */
    public static function countRows(string $table, int $liveMode): int
    {
        return (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM ' . self::getQuotedTableName($table) .
            ' WHERE `live_mode` = ' . (int) $liveMode
        );
    }

    /**
     * @param string $table
     * @param array $state
     * @param array $allowedOrderBy
     * @param int $liveMode
     * @param string $defaultOrderBy
     *
     * @return array
     * @throws PrestaShopDatabaseException
     */
    public static function fetchRows(
        string $table,
        array $state,
        array $allowedOrderBy,
        int $liveMode,
        $defaultOrderBy = 'id'
    ): array
    {
        $sort = self::normalizeSort($state, $allowedOrderBy, $defaultOrderBy);

        $rows = Db::getInstance()->executeS(
            'SELECT * FROM ' . self::getQuotedTableName($table) .
            ' WHERE `live_mode` = ' . (int) $liveMode .
            ' ORDER BY `' . bqSQL($sort['order_by']) . '` ' . $sort['order_way'] .
            ' LIMIT ' . (int) $state['offset'] . ', ' . (int) $state['limit']
        );

        return is_array($rows) ? $rows : array();
    }

    /**
     * Validate the requested sort column and direction.
     *
     * @param array $state
     * @param array $allowedOrderBy
     * @param string $defaultOrderBy
     *
     * @return array{order_by:string,order_way:string}
     */
    private static function normalizeSort(array $state, array $allowedOrderBy, $defaultOrderBy): array
    {
        if ($allowedOrderBy === []) {
            throw new \InvalidArgumentException('At least one sortable column is required.');
        }

        foreach ($allowedOrderBy as $column) {
            if (!is_string($column) || 1 !== preg_match('/\A[A-Za-z0-9_]+\z/', $column)) {
                throw new \InvalidArgumentException('Invalid sortable column.');
            }
        }

        $allowedOrderBy = array_values(array_unique($allowedOrderBy));
        if (!is_string($defaultOrderBy) || !in_array($defaultOrderBy, $allowedOrderBy, true)) {
            $defaultOrderBy = $allowedOrderBy[0];
        }

        $requestedOrderBy = isset($state['order_by']) && is_scalar($state['order_by'])
            ? (string) $state['order_by']
            : '';
        $requestedOrderWay = isset($state['order_way']) && is_scalar($state['order_way'])
            ? Tools::strtoupper((string) $state['order_way'])
            : '';

        return array(
            'order_by' => in_array($requestedOrderBy, $allowedOrderBy, true)
                ? $requestedOrderBy
                : $defaultOrderBy,
            'order_way' => $requestedOrderWay === 'DESC' ? 'DESC' : 'ASC',
        );
    }

    /**
     * Quote a module table name after validating it as a simple identifier.
     *
     * @param string $table
     *
     * @return string
     */
    private static function getQuotedTableName(string $table): string
    {
        if (1 !== preg_match('/\A[A-Za-z0-9_]+\z/', $table)) {
            throw new \InvalidArgumentException('Invalid table name.');
        }

        return '`' . bqSQL(_DB_PREFIX_ . $table) . '`';
    }

    /**
     * @param string $listId
     * @param string $table
     * @param array $allowedOrderBy
     * @param int $liveMode
     * @param string $defaultOrderBy
     * @param Context|null $context
     * @param int $defaultLimit
     *
     * @return array{list_id:string,rows:array,total:int,state:array}
     * @throws PrestaShopDatabaseException
     */
    public static function loadPage(
        $listId,
        $table,
        array $allowedOrderBy,
        int $liveMode,
        $defaultOrderBy = 'id',
        $context = null,
        $defaultLimit = self::DEFAULT_LIMIT
    ) {
        $state = self::resolveState($listId, $context, $defaultLimit);
        $sort = self::normalizeSort($state, $allowedOrderBy, $defaultOrderBy);
        $state['order_by'] = $sort['order_by'];
        $state['order_way'] = $sort['order_way'];
        $total = self::countRows($table, $liveMode);
        $state = self::normalizeState($state, $total);

        return array(
            'list_id' => $listId,
            'rows' => self::fetchRows($table, $state, $allowedOrderBy, $liveMode, $defaultOrderBy),
            'total' => $total,
            'state' => $state,
        );
    }

    /**
     * @param HelperList $helper
     * @param string $listId
     * @param array $state
     * @param int $listTotal
     *
     * @return void
     */
    public static function configureHelper(HelperList $helper, $listId, array $state, $listTotal)
    {
        $helper->list_id = $listId;
        $helper->_default_pagination = (int) $state['limit'];
        $helper->_pagination = self::$options;
        $helper->listTotal = (int) $listTotal;
        $helper->orderBy = (string) $state['order_by'];
        $helper->orderWay = (string) $state['order_way'];
    }

}
