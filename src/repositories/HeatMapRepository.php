<?php

namespace nskbalistic\yii2\heatmap\repositories;

use nskbalistic\yii2\heatmap\HeatMap;
use Yii;

class HeatMapRepository
{
    public static function getTableList(): array
    {
        return Yii::$app->db->schema->getTableNames();
    }

    /**
     * @return void
     * @throws \yii\db\Exception
     */
    public static function createHeatMapTableIfNotExist(): void
    {
        if (!in_array(HeatMap::$tableName, self::getTableList())) {
            $quoteTableName = \Yii::$app->db->quoteTableName(HeatMap::$tableName);
            $sql = "CREATE TABLE $quoteTableName (
                controller varchar(255),
                action varchar(100),
                requests json,
                count int2,
                PRIMARY KEY(controller, action)
            )";
            Yii::$app->db->createCommand($sql)->execute();
        }
    }

    /**
     * @return void
     * @throws \yii\db\Exception
     */
    public static function dropHeatMapTable(): void
    {
        if (in_array(HeatMap::$tableName, self::getTableList())) {
            $quoteTableName = \Yii::$app->db->quoteTableName(HeatMap::$tableName);
            Yii::$app->db->createCommand("DROP TABLE $quoteTableName")->execute();
        }
    }
}