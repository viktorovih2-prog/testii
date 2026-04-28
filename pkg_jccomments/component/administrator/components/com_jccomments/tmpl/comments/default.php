<?php

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

HTMLHelper::_('behavior.multiselect');

$filterSearch    = $this->state ? $this->state->get('filter.search') : '';
$filterState     = $this->state ? $this->state->get('filter.state') : '';
$filterArticleId = $this->state ? $this->state->get('filter.article_id') : '';

?>

<form action="<?php echo Route::_('index.php?option=com_jccomments&view=comments'); ?>"
      method="post"
      name="adminForm"
      id="adminForm">

    <div class="row g-2 align-items-center mb-3">
        <div class="col-auto">
            <input
                type="text"
                name="filter_search"
                id="filter_search"
                class="form-control"
                value="<?php echo htmlspecialchars((string) $filterSearch, ENT_QUOTES, 'UTF-8'); ?>"
                placeholder="<?php echo Text::_('JSEARCH_FILTER'); ?>"
            >
        </div>

        <div class="col-auto">
            <select name="filter_state" id="filter_state" class="form-select">
                <option value=""><?php echo Text::_('JOPTION_SELECT_PUBLISHED'); ?></option>

                <option value="1" <?php echo (string) $filterState === '1' ? 'selected' : ''; ?>>
                    <?php echo Text::_('JPUBLISHED'); ?>
                </option>

                <option value="0" <?php echo (string) $filterState === '0' ? 'selected' : ''; ?>>
                    <?php echo Text::_('JUNPUBLISHED'); ?>
                </option>
            </select>
        </div>

        <div class="col-auto">
            <input
                type="number"
                name="filter_article_id"
                id="filter_article_id"
                class="form-control"
                value="<?php echo $filterArticleId ? (int) $filterArticleId : ''; ?>"
                placeholder="<?php echo Text::_('COM_JCCOMMENTS_ARTICLE_ID'); ?>"
            >
        </div>

        <div class="col-auto">
            <button type="submit" class="btn btn-primary">
                <?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?>
            </button>
        </div>

        <div class="col-auto">
            <a class="btn btn-secondary"
               href="<?php echo Route::_('index.php?option=com_jccomments&task=comments.resetFilters'); ?>">
                <?php echo Text::_('JSEARCH_FILTER_CLEAR'); ?>
            </a>
        </div>
    </div>

    <table class="table table-striped">
        <thead>
            <tr>
                <th width="1%" class="text-center">
                    <?php echo HTMLHelper::_('grid.checkall'); ?>
                </th>

                <th>
                    <?php echo Text::_('COM_JCCOMMENTS_COMMENT'); ?>
                </th>

                <th>
                    <?php echo Text::_('COM_JCCOMMENTS_ARTICLE'); ?>
                </th>

                <th>
                    <?php echo Text::_('COM_JCCOMMENTS_AUTHOR'); ?>
                </th>

                <th>
                    <?php echo Text::_('JSTATUS'); ?>
                </th>

                <th>
                    <?php echo Text::_('JDATE'); ?>
                </th>

                <th width="1%" class="text-center">
                    ID
                </th>
            </tr>
        </thead>

        <tbody>
            <?php if (!empty($this->items)) : ?>
                <?php foreach ($this->items as $i => $item) : ?>
                    <tr>
                        <td class="text-center">
                            <?php echo HTMLHelper::_('grid.id', $i, $item->id); ?>
                        </td>

                        <td>
                            <a href="<?php echo Route::_('index.php?option=com_jccomments&task=comment.edit&id=' . (int) $item->id); ?>">
                                <?php echo nl2br(htmlspecialchars(mb_substr((string) $item->comment, 0, 200), ENT_QUOTES, 'UTF-8')); ?>
                            </a>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($item->article_title ?: ('#' . $item->article_id), ENT_QUOTES, 'UTF-8'); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($item->name, ENT_QUOTES, 'UTF-8'); ?>

                            <?php if (!empty($item->email)) : ?>
                                <br>
                                <small><?php echo htmlspecialchars($item->email, ENT_QUOTES, 'UTF-8'); ?></small>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php echo (int) $item->state === 1 ? Text::_('JPUBLISHED') : Text::_('JUNPUBLISHED'); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($item->created, ENT_QUOTES, 'UTF-8'); ?>
                        </td>

                        <td class="text-center">
                            <?php echo (int) $item->id; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr>
                    <td colspan="7">
                        <?php echo Text::_('COM_JCCOMMENTS_NO_COMMENTS'); ?>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if ($this->pagination) : ?>
        <?php echo $this->pagination->getListFooter(); ?>
    <?php endif; ?>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>