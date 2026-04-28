<?php

namespace Joomla\Component\Jccomments\Site\Helper;

defined('_JEXEC') or die;

use Joomla\Registry\Registry;

final class RulesHelper
{
    public static function isAllowed(int $articleId, int $catid, Registry $params): bool
    {
        if ($articleId <= 0) {
            return false;
        }

        $categoriesMode = (string) $params->get('categories_mode', 'all');
        $articlesMode   = (string) $params->get('articles_mode', 'all');

        $categories = self::toIntArray($params->get('categories', []));
        $articles   = self::toIntArray($params->get('articles', ''));

        if ($categoriesMode === 'include' && !in_array($catid, $categories, true)) {
            return false;
        }

        if ($categoriesMode === 'exclude' && in_array($catid, $categories, true)) {
            return false;
        }

        if ($articlesMode === 'include' && !in_array($articleId, $articles, true)) {
            return false;
        }

        if ($articlesMode === 'exclude' && in_array($articleId, $articles, true)) {
            return false;
        }

        return true;
    }

    private static function toIntArray(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(
                array_filter(
                    array_map('intval', $value)
                )
            );
        }

        $value = str_replace(["\r", "\n", ';'], ',', (string) $value);

        return array_values(
            array_filter(
                array_map(
                    'intval',
                    array_map('trim', explode(',', $value))
                )
            )
        );
    }
}