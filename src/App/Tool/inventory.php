<?php

declare(strict_types=1);

namespace AI;
use ./db.php
use .../../JSON.php;
use NeuronAI\Tools\PropertyType;
use NeuronAI\Tools\Tool;
use NeuronAI\Tools\ToolProperty;

class App/Tool/inventory extends Tool
{
    public function __construct()
    {
        // Define Tool name and description
        parent::__construct(
            'App/Tool/inventory',
            'Find the cell line inventory',
        );
    }

    /**
     * Properties are the input arguments of the __invoke method.
     */
    protected function properties(): array
    {
        return [
            new ToolProperty(
                name: 'input',
                type: PropertyType::STRING,
                description: 'The name of cell line to search for',
                required: true,
            ),
        ];
    }

    /**
     * Implementing the tool logic
     */
    public function __invoke(string $input): string
    {
        // ...
        $conn = getDbConnection();
        $keyword = '%' . strtoupper($input) . "%";
        $sql = "SELECT * FROM cells.cell_mv_batch WHERE keyword like " . JSON::escape($keyword);
        $query = array("data" => $sql);
        return JSON::getData($conn, $query, $limit, true);

    }
}
