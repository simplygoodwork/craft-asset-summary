<?php

namespace simplygoodwork\assetsummary\utilities;

use Craft;
use craft\base\Utility;
use craft\elements\Asset;
use craft\helpers\Assets;

/**
 * Assets Summary Utility
 */
class AssetsSummaryUtility extends Utility
{
    public static function displayName(): string
    {
        return Craft::t('asset-summary', 'Assets Summary');
    }

    public static function id(): string
    {
        return 'assets-summary';
    }

	public static function icon(): ?string
    {
        return Craft::getAlias('@vendor/simplygoodwork/craft-asset-summary/src/icon-mask.svg');
    }

    public static function contentHtml(): string
    {
        $volumes = Craft::$app->getVolumes()->getAllVolumes();
        $volumeData = [];
        $totalSize = 0;
        $totalAssets = 0;

        $db = Craft::$app->getDb();

        foreach ($volumes as $volume) {
            // Use raw SQL to efficiently calculate sum and count without loading assets into memory
            $result = $db->createCommand(
                'SELECT COUNT(*) as assetCount, COALESCE(SUM(size), 0) as totalSize
                 FROM {{%assets}}
                 WHERE volumeId = :volumeId',
                [':volumeId' => $volume->id]
            )->queryOne();

            $volumeSize = (int)$result['totalSize'];
            $assetCount = (int)$result['assetCount'];

            $volumeData[] = [
                'name' => $volume->name,
                'size' => $volumeSize,
                'assetCount' => $assetCount,
            ];

            $totalSize += $volumeSize;
            $totalAssets += $assetCount;
        }

        // Check for orphaned assets (no volume)
        $orphanedResult = $db->createCommand(
            'SELECT COUNT(*) as assetCount, COALESCE(SUM(size), 0) as totalSize
             FROM {{%assets}}
             WHERE volumeId IS NULL'
        )->queryOne();

        $orphanedSize = (int)$orphanedResult['totalSize'];
        $orphanedCount = (int)$orphanedResult['assetCount'];

        if ($orphanedCount > 0) {
            $volumeData[] = [
                'name' => 'Orphaned Assets (No Volume)',
                'size' => $orphanedSize,
                'assetCount' => $orphanedCount,
            ];

            $totalSize += $orphanedSize;
            $totalAssets += $orphanedCount;
        }

        // Get data by media type with top 10 files for each
        $mediaTypeData = self::getMediaTypeDataWithTopFiles($db);

        return Craft::$app->getView()->renderTemplate('asset-summary/_utility', [
            'totalSize' => $totalSize,
            'totalAssets' => $totalAssets,
            'volumeData' => $volumeData,
            'mediaTypeData' => $mediaTypeData,
        ]);
    }

    private static function getMediaTypeDataWithTopFiles($db): array
    {
        // Define media type categories based on Craft's kind column values
        // (including extra types configured using GeneralConfig::extraFileKinds)
        $categories = [];
        foreach (Assets::getFileKinds() as $key => $fileKind) {
            $categories[$fileKind['label']] = $key;
        }

        $results = [];

        foreach ($categories as $type => $kindValue) {
            // Get totals for this type
            $result = $db->createCommand(
                'SELECT COUNT(*) as assetCount, COALESCE(SUM(size), 0) as totalSize
                 FROM {{%assets}}
                 WHERE kind = :kind',
                [':kind' => $kindValue]
            )->queryOne();

            // Get top 10 largest files for this type
            $topFiles = $db->createCommand(
                'SELECT id, filename, size
                 FROM {{%assets}}
                 WHERE kind = :kind
                 ORDER BY size DESC
                 LIMIT 10',
                [':kind' => $kindValue]
            )->queryAll();

            // Ignore 0 counts
            if ($result['assetCount'] == 0) {
                continue;
            }

            $results[$type] = [
                'type' => $type,
                'count' => (int)$result['assetCount'],
                'size' => (int)$result['totalSize'],
                'topFiles' => array_map(function($row) {
                    return [
                        'id' => $row['id'],
                        'filename' => $row['filename'],
                        'size' => (int)$row['size'],
						'cpEditUrl' => 'assets/edit/' . $row['id']
                    ];
                }, $topFiles),
            ];
        }

        // Get "Other" by excluding known types
        $notInKeysArray = [];
        $notInParams = [];
        foreach ($categories as $category) {
            $notInKeysArray[] = ':not_in_' . count($notInKeysArray);
            $notInParams[end($notInKeysArray)] = $category;
        }
        $notInKeys = implode(', ', $notInKeysArray);

        $result = $db->createCommand(
            'SELECT COUNT(*) as assetCount, COALESCE(SUM(size), 0) as totalSize
             FROM {{%assets}}
             WHERE kind NOT IN (' . $notInKeys . ')',
            $notInParams
        )->queryOne();

        // Get top 5 largest files for "Other"
        $topFiles = $db->createCommand(
            'SELECT id, filename, size
             FROM {{%assets}}
             WHERE kind NOT IN (' . $notInKeys . ')
             ORDER BY size DESC
             LIMIT 10',
            $notInParams
        )->queryAll();

        $results['Other'] = [
            'type' => 'Other',
            'count' => (int)$result['assetCount'],
            'size' => (int)$result['totalSize'],
            'topFiles' => array_map(function($row) {
                return [
                    'id' => $row['id'],
                    'filename' => $row['filename'],
                    'size' => (int)$row['size'],
					'cpEditUrl' => 'assets/edit/' . $row['id']
                ];
            }, $topFiles),
        ];

        return $results;
    }
}
