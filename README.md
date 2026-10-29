Расширение для более удобного мониторинга количества запроссов к бд.

## Настройка подключения к БД

Для работы расширения требуется в настройках бд указать `'enableLogging' => true` пример:

```php
return [
    'components' => [
        'db' => [
            'class' => 'yii\db\Connection',
            'dsn' => 'mysql:host=localhost;dbname=test',
            'username' => 'admin',
            'password' => 'password',
            'charset' => 'utf8',
            'enableLogging' => true,
        ],
    ],
];
```
## Настройки консоли

Добавить указатель на консольный контроллер в конфиге консоли. В шаблоне advanced - console/config/main.php

```php
'controllerMap' => [
    'heatmap' => 'Nskbalistic\Yii2\Heatmap\Controllers\ConsoleController',
]
```

Пример запуска: 

```php yii heatmap/request-count-top 5```

## Загрузки компонента

Добавить в список компонентов:

```php 
    'components' => [
        'log' => [
            'targets' => [
                [
                    'class' => 'nskbalistic\yii2\heatmap\HeatMap',
                    'levels' => \yii\log\Logger::LEVEL_INFO,
                    'tableName' => 'heat_map_test',
                    'requestCountMin' => 10,
                    'percentDiffMin' => 10,
                ],
            ],
        ],
    ],
```
* **tableName** - имя таблицы в бд для хранения данных
* **requestCountMin** - количество запросов начиная с которого будет идти запись в таблицу. К примеру, если нужно отобразить только action'ы с количеством запросов больше 10.
* **percentDiffMin** - разница в процентах с предыдущим количеством запросов текущего метода. Если разница с прошлым количеством не привышает указанных процентов, то данные в бд не обновляются.
