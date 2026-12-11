<?php

function getGameFilters(array $input, bool $isAdmin = false): array
{
    $search = is_string($input['search'] ?? null)
        ? trim($input['search']) : '';

    $developer = is_string($input['developer'] ?? null)
        ? trim($input['developer']) : '';

    $gameID = filter_var(
        $input['game_id'] ?? '', FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $categoryID = filter_var(
        $input['category_id'] ?? '', FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $allowedSorts = [
        'title_asc' => 'g.Title ASC',
        'title_desc' => 'g.Title DESC',
        'price_asc' => 'g.Price ASC',
        'price_desc' => 'g.Price DESC',
        'id_asc' => 'g.GameID ASC',
        'id_desc' => 'g.GameID DESC',
        'date_asc' => 'g.ReleaseDate IS NULL, g.ReleaseDate ASC',
        'date_desc' => 'g.ReleaseDate IS NULL, g.ReleaseDate DESC',
        'category_asc' => 'c.CategoryName ASC, g.Title ASC'
    ];

    $sort = $input['sort'] ?? 'title_asc';

    if (!is_string($sort) || !isset($allowedSorts[$sort])) {
        $sort = 'title_asc';
    }

    $limit = filter_var(
        $input['limit'] ?? 20, FILTER_VALIDATE_INT
    );

    if (!in_array($limit, [20, 40, 60, 80, 100], true)) {
        $limit = 20;
    }

    $page = filter_var(
        $input['page'] ?? 1, FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    ) ?: 1;

    $conditions = [];
    $params = [];

    // Administrative status filter
    $status = 'active';

    if ($isAdmin) {

        $status = $input['status'] ?? 'all';

        if (!is_string($status) ||
            !in_array($status, ['all', 'active', 'archived'], true)) {
            $status = 'all';
        }
    }

    // Control archived game visibility
    if ($status === 'active') {
        $conditions[] = 'g.DeletedAt IS NULL';
    } elseif ($status === 'archived') {
        $conditions[] = 'g.DeletedAt IS NOT NULL';
    }

    if ($search !== '') {
        $conditions[] = 'g.Title LIKE ?';
        $params[] = '%' . $search . '%';
    }

    if ($gameID !== false) {
        $conditions[] = 'g.GameID = ?';
        $params[] = $gameID;
    }

    if ($categoryID !== false) {
        $conditions[] = 'g.CategoryID = ?';
        $params[] = $categoryID;
    }

    if ($developer !== '') {
        $conditions[] = 'd.DeveloperName LIKE ?';
        $params[] = '%' . $developer . '%';
    }

    return [
        'search' => $search,
        'game_id' => $gameID ?: '',
        'category_id' => $categoryID ?: '',
        'developer' => $developer,
        'status' => $status,
        'sort' => $sort,
        'limit' => $limit,
        'page' => $page,
        'conditions' => $conditions,
        'params' => $params,
        'where' => $conditions
            ? 'WHERE ' . implode(' AND ', $conditions)
            : '',
        'order' => $allowedSorts[$sort] . ', g.GameID ASC'
    ];
}