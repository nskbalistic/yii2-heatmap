<?php

namespace nskbalistic\yii2\heatmap\models;

use nskbalistic\yii2\heatmap\HeatMap;
use yii\db\ActiveRecord;

/**
 * @property string $controller
 * @property string $action
 * @property array $requests
 * @property int $count
 */
class HeatMapModel extends ActiveRecord
{
    public static function tableName(): string
    {
        return \Yii::$app->db->quoteTableName(HeatMap::$tableName);
    }

    public static function primaryKey(): array
    {
        return ['controller', 'action'];
    }

    public function rules(): array
    {
        return [
            [['controller', 'action', 'count'], 'required'],
            [['count'], 'integer'],
            [['controller'], 'string', 'max' => 255],
            [['action'], 'string', 'max' => 100],
            [['requests'], 'validateRequests'],
        ];
    }

    public function validateRequests(): void
    {
        if (!is_array($this->requests)) {
            $this->addError('request', \Yii::t('app', 'Requests must be an array'));
        }
        foreach ($this->requests as $key => $request) {
            if (!(
                    isset($request['count'], $request['sql'])
                    && is_integer($request['count'])
                    && is_string($request['sql'])
                )
            ) {
                $this->addError('request.' . $key, \Yii::t('app', 'Wrong request parameters'));
            }
        }
    }
}