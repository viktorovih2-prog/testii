<?php

namespace Joomla\Component\Jccomments\Administrator\Table;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseDriver;

final class CommentTable extends Table
{
    public function __construct(DatabaseDriver $db)
    {
        parent::__construct('#__jccomments_comments', 'id', $db);
    }

    public function check(): bool
    {
        $this->article_id = (int) $this->article_id;
        $this->catid      = (int) $this->catid;
        $this->parent_id  = (int) $this->parent_id;
        $this->user_id    = (int) $this->user_id;
        $this->state      = (int) $this->state;

        $this->name    = trim((string) $this->name);
        $this->email   = trim((string) $this->email);
        $this->comment = trim((string) $this->comment);

        if ($this->article_id <= 0) {
            $this->setError('Article ID is required.');
            return false;
        }

        if ($this->comment === '') {
            $this->setError('Comment text is required.');
            return false;
        }

        if ($this->name === '') {
            $this->name = 'Guest';
        }

        if (empty($this->created)) {
            $this->created = Factory::getDate()->toSql();
        }

        if (!in_array($this->state, [0, 1], true)) {
            $this->state = 0;
        }

        return true;
    }

    public function store($updateNulls = true): bool
    {
        if (!empty($this->id)) {
            $this->modified = Factory::getDate()->toSql();
        }

        return parent::store($updateNulls);
    }
}