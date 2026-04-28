<?php

namespace Joomla\Component\Jccomments\Administrator\View\Comments;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

final class HtmlView extends BaseHtmlView
{
    protected $items = [];
    protected $pagination = null;
    protected $state = null;

    public function display($tpl = null): void
    {
        $items = $this->get('Items');

        if ($items === false || $items === null) {
            $items = [];
        }

        $this->items = $items;

        $this->pagination = $this->get('Pagination');
        $this->state      = $this->get('State');

        if ($this->pagination === false) {
            $this->pagination = null;
        }

        if ($this->state === false) {
            $this->state = null;
        }

        $user = Factory::getApplication()->getIdentity();

        ToolbarHelper::title(Text::_('COM_JCCOMMENTS_COMMENTS'), 'comments');

        ToolbarHelper::editList('comment.edit');
        ToolbarHelper::publish('comments.publish');
        ToolbarHelper::unpublish('comments.unpublish');
        ToolbarHelper::deleteList(Text::_('JGLOBAL_CONFIRM_DELETE'), 'comments.delete');
        ToolbarHelper::custom('comments.anonymize', 'privacy', '', 'COM_JCCOMMENTS_ANONYMIZE', true);

        if ($user->authorise('core.admin', 'com_jccomments')) {
            ToolbarHelper::preferences('com_jccomments');
        }

        parent::display($tpl);
    }
}