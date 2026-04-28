<?php

namespace Joomla\Component\Jccomments\Administrator\View\Comment;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

final class HtmlView extends BaseHtmlView
{
    protected $form;
    protected $item;

    public function display($tpl = null): void
    {
        $this->form = $this->get('Form');
        $this->item = $this->get('Item');

        ToolbarHelper::title(Text::_('COM_JCCOMMENTS_EDIT_COMMENT'), 'comment');
        ToolbarHelper::apply('comment.apply');
        ToolbarHelper::save('comment.save');
        ToolbarHelper::cancel('comment.cancel');

        parent::display($tpl);
    }
}