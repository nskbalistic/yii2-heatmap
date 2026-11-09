<?php

namespace nskbalistic\yii2\heatmap;

use nskbalistic\yii2\heatmap\models\HeatMapModel;
use nskbalistic\yii2\heatmap\repositories\HeatMapRepository;
use Yii;
use yii\log\Target;

class HeatMap extends Target
{
    /** @var string Имя таблицы для хранения статистики. */
    public static string $tableName = 'heat_map';
    /** @var int До данного значения, количество запросов к бд фиксироваться не будет. */
    public int $requestCountMin = 10;
    /** @var int Процент расхождение с прошлым результатом. */
    public int $percentDiffMin = 10;
    public $exportInterval = 0;
    public $logVars = [];

    /**
     * @inheritdoc
     */
    public static function filterMessages($messages, $levels = 0, $categories = [], $except = []): array
    {
        $messages = parent::filterMessages($messages, $levels, $categories, $except);
        $escapedTables = array_map('preg_quote', HeatMapRepository::getTableList());
        $pattern = '/[`"](' . implode('|', $escapedTables) . ')[`"]/i';
        return array_filter($messages, function ($message) use ($pattern) {
            return strpos($message[0], 'SHOW') !== 0 && preg_match($pattern, $message[0]);
        });
    }

    /**
     * @return void
     * @throws \yii\db\Exception
     * @internal
     */
    public function init(): void
    {
        parent::init();
        try {
            HeatMapRepository::createHeatMapTableIfNotExist();
        } catch (\Throwable $e) {
            Yii::error('HeatMap: failed to create table: ' . $e->getMessage());
        }
    }

    /**
     * Обновление данных в таблице
     *
     * @return void
     * @throws \Throwable
     * @throws \yii\db\Exception
     * @throws \yii\db\StaleObjectException
     */
    public function export(): void
    {
        $actualCount = count($this->messages);
        $isHot = $actualCount > $this->requestCountMin;
        $controller = get_class(\Yii::$app->requestedAction->controller);
        $action = \Yii::$app->requestedAction->id;

        $heatMap = HeatMapModel::findOne(['controller' => $controller, 'action' => $action]) ?? new HeatMapModel(['count' => 0]);

        if (!($heatMap->isNewRecord || $isHot)) {
            $heatMap->delete();
            return;
        }

        //Делает запись если запросов больше $requestCountMin и расхождение с прошлым показателем больше $percentDiffMin%.
        if ($isHot
            && (100 / ($heatMap->count ?: 1) * abs($heatMap->count - $actualCount)) > $this->percentDiffMin
        ) {
            try {
                $heatMap->count = $actualCount;
                $heatMap->controller = $controller;
                $heatMap->action = $action;
                $requests = [];
                foreach ($this->messages as $message) {
                    $file = null;
                    if (isset($message[4][0])) {
                        $file = $message[4][0]['file'] . ':' . $message[4][0]['line'];
                    }
                    if (isset($requests[$file])) {
                        $requests[$file]['count']++;
                    } else {
                        $requests[$file] = [
                            'sql' => $message[0],
                            'file' => $file,
                            'count' => 1,
                        ];
                    }
                }
                uasort($requests, function ($a, $b) {
                    return $b['count'] <=> $a['count'];
                });

                $heatMap->requests = array_values($requests);

                if (!$heatMap->save()) {
                    Yii::error('HeatMap: failed to save record for ' . $controller . '::' . $action);
                }
            } catch (\Throwable $e) {
                Yii::error('HeatMap export error: ' . $e->getMessage());
            }
        }
    }

    protected function setTableName(string $tableName): void
    {
        self::$tableName = $tableName;
    }
}