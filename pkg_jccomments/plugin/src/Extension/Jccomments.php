<?php

namespace Joomla\Plugin\Content\Jccomments\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Component\Jccomments\Site\Helper\RulesHelper;

final class Jccomments extends CMSPlugin
{
    protected $autoloadLanguage = true;

    public function onContentAfterDisplay(string $context, object &$article, object &$params, int $page = 0): string
    {
        if ($context !== 'com_content.article') {
            return '';
        }

        if (empty($article->id)) {
            return '';
        }

        $componentParams = ComponentHelper::getParams('com_jccomments');

        $articleId = (int) $article->id;
        $catid     = (int) ($article->catid ?? 0);

        if (!RulesHelper::isAllowed($articleId, $catid, $componentParams)) {
            return '';
        }

        return $this->renderLayout($articleId, $componentParams);
    }

    private function renderLayout(int $articleId, $params): string
    {
        $app   = Factory::getApplication();
        $db    = Factory::getContainer()->get('DatabaseDriver');
        $user  = $app->getIdentity();
        $input = $app->getInput();

        $limit      = max(1, (int) $params->get('comments_per_page', 10));
        $limitstart = max(0, $input->getInt('jcclimitstart', 0));

        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__jccomments_comments'))
            ->where($db->quoteName('article_id') . ' = :article_id')
            ->where($db->quoteName('state') . ' = 1')
            ->bind(':article_id', $articleId);

        $total = (int) $db->setQuery($query)->loadResult();

        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__jccomments_comments'))
            ->where($db->quoteName('article_id') . ' = :article_id')
            ->where($db->quoteName('state') . ' = 1')
            ->order($db->quoteName('created') . ' ASC')
            ->bind(':article_id', $articleId);

        $comments = $db->setQuery($query, $limitstart, $limit)->loadObjectList();
		
		$this->attachLikesData($comments);

        $commentsTree = $this->buildTree($comments);

        $layout = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $params->get('layout', 'default'));

        if ($layout === '') {
            $layout = 'default';
        }

        $template = $app->getTemplate();

        $override = JPATH_SITE . '/templates/' . $template . '/html/plg_content_jccomments/' . $layout . '.php';
        $fallback = JPATH_PLUGINS . '/content/jccomments/tmpl/' . $layout . '.php';

        if (!is_file($override) && !is_file($fallback)) {
            $fallback = JPATH_PLUGINS . '/content/jccomments/tmpl/default.php';
        }

        $path = is_file($override) ? $override : $fallback;

        ob_start();

        $data = [
            'articleId'    => $articleId,
            'comments'     => $comments,
            'commentsTree' => $commentsTree,
            'total'        => $total,
            'limit'        => $limit,
            'limitstart'   => $limitstart,
            'user'         => $user,
            'params'       => $params,
        ];

        extract($data, EXTR_SKIP);

        include $path;

        return ob_get_clean();
    }

    private function buildTree(array $comments): array
    {
        $items = [];
        $tree  = [];

        foreach ($comments as $comment) {
            $comment->children = [];
            $items[(int) $comment->id] = $comment;
        }

        foreach ($items as $id => $comment) {
            $parentId = (int) $comment->parent_id;

            if ($parentId > 0 && isset($items[$parentId])) {
                $items[$parentId]->children[] = $comment;
            } else {
                $tree[] = $comment;
            }
        }

        return $tree;
    }
	
	private function attachLikesData(array $comments): void
{
    if (!$comments) {
        return;
    }

    $app   = Factory::getApplication();
    $db    = Factory::getContainer()->get('DatabaseDriver');
    $user  = $app->getIdentity();
    $input = $app->getInput();

    $ids = [];

    foreach ($comments as $comment) {
        $comment->likes_count = 0;
        $comment->liked_by_me = 0;
        $ids[] = (int) $comment->id;
    }

    $ids = array_values(array_unique(array_filter($ids)));

    if (!$ids) {
        return;
    }

    $query = $db->getQuery(true)
        ->select([
            $db->quoteName('comment_id'),
            'COUNT(*) AS likes_count',
        ])
        ->from($db->quoteName('#__jccomments_likes'))
        ->whereIn($db->quoteName('comment_id'), $ids)
        ->group($db->quoteName('comment_id'));

    $likes = $db->setQuery($query)->loadObjectList('comment_id');

    $ipHash = hash('sha256', $input->server->getString('REMOTE_ADDR', ''));

    $query = $db->getQuery(true)
        ->select($db->quoteName('comment_id'))
        ->from($db->quoteName('#__jccomments_likes'))
        ->whereIn($db->quoteName('comment_id'), $ids);

    if (!$user->guest) {
        $query->where($db->quoteName('user_id') . ' = :user_id')
            ->bind(':user_id', $user->id);
    } else {
        $query->where($db->quoteName('ip_hash') . ' = :ip_hash')
            ->bind(':ip_hash', $ipHash);
    }

    $likedIds = array_map('intval', $db->setQuery($query)->loadColumn());

    foreach ($comments as $comment) {
        $id = (int) $comment->id;

        if (isset($likes[$id])) {
            $comment->likes_count = (int) $likes[$id]->likes_count;
        }

        if (in_array($id, $likedIds, true)) {
            $comment->liked_by_me = 1;
        }
    }
    }
}