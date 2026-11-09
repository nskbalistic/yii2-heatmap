<?php

namespace nskbalistic\yii2\heatmap\controllers;

use nskbalistic\yii2\heatmap\models\HeatMapModel;
use nskbalistic\yii2\heatmap\repositories\HeatMapRepository;
use yii\console\Controller;
use yii\helpers\Console;

/**
 * Console controller for database load heatmap tools.
 *
 * Provides commands to initialize the heatmap table, display top N most
 * requested actions with a visual bar chart, and recreate the table.
 */
class ConsoleController extends Controller
{
    /**
     * Initialization of the heatmap table.
     * @return void
     * @throws \yii\db\Exception
     */
    public function actionIndex(): void
    {
        HeatMapRepository::createHeatMapTableIfNotExist();
        Console::output("Heat map table created successfully.");
    }

    /**
     * Displays top N most requested actions with visual heatmap.
     *
     * Shows a ranked list of the most frequently called controller actions,
     * then allows interactive drill-down into specific action details including
     * file-level request distribution.
     *
     * @param int $count Number of top actions to display (default: 10)
     * @return void
     */
    public function actionRequestCountTop(int $count = 10): void
    {
        $top = HeatMapModel::find()->orderBy('count DESC')->limit($count)->all();

        if (empty($top)) {
            Console::output("Nothing to show.");
            exit;
        }

        $this->drowMapHeader(['Request count', 'Action']);

        $actions = [];
        $maxRequestCount = $top[0]->count;

        /** @var HeatMapModel $item */
        foreach ($top as $index => $item) {
            $actionIndex = $index + 1;
            $actions[$actionIndex] = $item->controller . '::action' . ucfirst($item->action);
            $this->drowMapBody($actionIndex, $item->count, $maxRequestCount, $actions[$actionIndex]);
        }

        $input = trim(Console::prompt('Enter a number for detailed breakdown:'));
        if (is_numeric($input) && array_key_exists($input, $actions)) {
            Console::output('Detail for ' . $actions[$input] . ':');
            $this->drowMapHeader(['Request count', 'File (or sql if file unknown)']);
            $maxRequestCount = $top[$input - 1]->requests[0]['count'];
            foreach ($top[$input - 1]->requests as $index => $item) {
                $this->drowMapBody($index + 1, $item['count'], $maxRequestCount, $item['file'] ?? $item['sql']);
            }
        } else {
            Console::output('Wrong choice.');
        }
        flush();
    }

    /**
     * Recreated heat map table
     * @return void
     * @throws \yii\db\Exception
     */
    public function actionFresh(): void
    {
        HeatMapRepository::dropHeatMapTable();
        HeatMapRepository::createHeatMapTableIfNotExist();
        Console::output('Recreated heat map table successfully.');
    }

    private function drowMapHeader(array $headers, int $width = 50): void
    {
        $headerConsoleStr = '';
        foreach ($headers as $header) {
            $headerLength = strlen($header);
            $headerPass = str_repeat(' ', round($width / 2) - round($headerLength / 2));
            $headerConsoleStr .= $headerPass . $header . $headerPass;
        }
        Console::output($headerConsoleStr);
    }

    private function drowMapBody(int $index, int $requestCount, int $maxRequestCount, ?string $message, int $width = 40): void
    {
        $filled = floor($requestCount / $maxRequestCount * $width);
        $empty = $width - $filled;

        $bar = str_repeat('█', $filled) . str_repeat(' ', $empty);

        Console::output(sprintf('%s [%s] %d %s', str_pad($index . '.', 4, ' ', STR_PAD_LEFT), $bar, $requestCount, $message));
    }
}