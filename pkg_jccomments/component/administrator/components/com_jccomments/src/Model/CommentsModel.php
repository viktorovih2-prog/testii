<?php

namespace Joomla\Component\Jccomments\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\ListModel;

final class CommentsModel extends ListModel
{
    protected $context = 'com_jccomments.comments';

    protected function populateState($ordering = 'c.created', $direction = 'DESC'): void
    {
        $app = Factory::getApplication();

        $this->setState('filter.search', $app->getUserStateFromRequest(
            $this->context . '.filter.search',
            'filter_search',
            '',
            'string'
        ));

        $this->setState('filter.state', $app->getUserStateFromRequest(
            $this->context . '.filter.state',
            'filter_state',
            '',
            'cmd'
        ));

        $this->setState('filter.article_id', $app->getUserStateFromRequest(
            $this->context . '.filter.article_id',
            'filter_article_id',
            '',
            'int'
        ));

        parent::populateState($ordering, $direction);
    }

    protected function getListQuery()
    {
        $db = $this->getDatabase();

        $query = $db->getQuery(true)
            ->select([
                'c.*',
                'a.title AS article_title',
            ])
            ->from($db->quoteName('#__jccomments_comments', 'c'))
            ->leftJoin(
                $db->quoteName('#__content', 'a') .
                ' ON a.id = c.article_id'
            );

        $search = trim((string) $this->getState('filter.search'));

        if ($search !== '') {
            $like = '%' . $search . '%';

            $query->where(
                '(' .
                $db->quoteName('c.comment') . ' LIKE :search1 OR ' .
                $db->quoteName('c.name') . ' LIKE :search2 OR ' .
                $db->quoteName('c.email') . ' LIKE :search3 OR ' .
                $db->quoteName('a.title') . ' LIKE :search4' .
                ')'
            )
                ->bind(':search1', $like)
                ->bind(':search2', $like)
                ->bind(':search3', $like)
                ->bind(':search4', $like);
        }

        $state = $this->getState('filter.state');

        if ($state !== '' && $state !== null) {
            $state = (int) $state;

            $query->where($db->quoteName('c.state') . ' = :state')
                ->bind(':state', $state);
        }

        $articleFilter = $this->getState('filter.article_id');
        $articleId     = (int) $articleFilter;

        if ($articleFilter !== '' && $articleFilter !== null && $articleId > 0) {
            $query->where($db->quoteName('c.article_id') . ' = :article_id')
                ->bind(':article_id', $articleId);
        }

        $query->order($db->quoteName('c.created') . ' DESC');

        return $query;
    }
}