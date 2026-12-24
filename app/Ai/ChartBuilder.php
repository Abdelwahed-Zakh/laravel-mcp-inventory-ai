<?php

namespace App\Ai;

use InvalidArgumentException;

/**
 * Detects "chart of <metric> by category" requests and builds Chart.js-ready artifacts
 * from the category statistics returned by the MCP server.
 */
final class ChartBuilder
{
    private const METRICS = [
        'total_products' => 'Total products',
        'total_units' => 'Total stock units',
        'total_value' => 'Inventory value (TND)',
        'average_price' => 'Average price (TND)',
        'out_of_stock' => 'Out-of-stock products',
        'low_stock' => 'Low-stock products',
    ];

    private const PATTERN = '/^(?:give me |show me |create |generate )?(?:a )?'
        .'(horizontal bar chart|bar chart|chart bar|pie chart|doughnut chart|donut chart|chart)'
        .' (?:of |for )?(?:the )?'
        .'(total of products|total products|products|total stock units|stock units|inventory value|'
        .'average price|out-of-stock products|low-stock products)'
        .' (?:by|per) category[.!?]?$/i';

    /**
     * @return array{chart_type: string, metric: string}|null
     */
    public function match(string $prompt): ?array
    {
        if (! preg_match(self::PATTERN, strtolower(trim($prompt)), $matches)) {
            return null;
        }

        return [
            'chart_type' => match ($matches[1]) {
                'horizontal bar chart' => 'horizontal_bar',
                'pie chart' => 'pie',
                'doughnut chart', 'donut chart' => 'doughnut',
                default => 'bar',
            },
            'metric' => match ($matches[2]) {
                'inventory value' => 'total_value',
                'average price' => 'average_price',
                'stock units', 'total stock units' => 'total_units',
                'out-of-stock products' => 'out_of_stock',
                'low-stock products' => 'low_stock',
                default => 'total_products',
            },
        ];
    }

    /**
     * @param  array{chart_type: string, metric: string}  $intent
     */
    public function build(array $categories, array $intent): array
    {
        $label = self::METRICS[$intent['metric']] ?? throw new InvalidArgumentException('Unsupported chart metric.');

        $labels = [];
        $values = [];

        foreach ($categories as $category) {
            if (! isset($category['category'], $category[$intent['metric']]) || ! is_numeric($category[$intent['metric']])) {
                throw new InvalidArgumentException('Invalid category statistics.');
            }

            $labels[] = (string) $category['category'];
            $values[] = (float) $category[$intent['metric']];
        }

        return [
            'type' => 'chart',
            'chart_type' => $intent['chart_type'],
            'title' => $label.' by category',
            'labels' => $labels,
            'datasets' => [['label' => $label, 'data' => $values]],
        ];
    }
}
