<?php

namespace Joomla\Component\Jccomments\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

final class CommentsController extends BaseController
{
    public function publish(): void
    {
        $this->changeState(1);
    }

    public function unpublish(): void
    {
        $this->changeState(0);
    }

    public function delete(): void
    {
        $this->checkToken();

        $app = Factory::getApplication();
        $db  = Factory::getContainer()->get('DatabaseDriver');

        $ids = $app->getInput()->post->get('cid', [], 'array');
        $ids = array_values(array_filter(array_map('intval', $ids)));

        if (!$ids) {
            $app->enqueueMessage(Text::_('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'), 'warning');
            $this->setRedirect(Route::_('index.php?option=com_jccomments&view=comments', false));

            return;
        }

        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__jccomments_comments'))
            ->whereIn($db->quoteName('id'), $ids);

        $db->setQuery($query)->execute();

        $app->enqueueMessage(Text::_('COM_JCCOMMENTS_COMMENTS_DELETED'), 'message');

        $this->setRedirect(Route::_('index.php?option=com_jccomments&view=comments', false));
    }

    public function anonymize(): void
    {
        $this->checkToken();

        $app = Factory::getApplication();
        $db  = Factory::getContainer()->get('DatabaseDriver');

        $ids = $app->getInput()->post->get('cid', [], 'array');
        $ids = array_values(array_filter(array_map('intval', $ids)));

        if (!$ids) {
            $app->enqueueMessage(Text::_('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'), 'warning');
            $this->setRedirect(Route::_('index.php?option=com_jccomments&view=comments', false));

            return;
        }

        $anonymous = Text::_('COM_JCCOMMENTS_ANONYMOUS');

        $query = $db->getQuery(true)
            ->update($db->quoteName('#__jccomments_comments'))
            ->set($db->quoteName('name') . ' = :name')
            ->set($db->quoteName('email') . ' = ' . $db->quote(''))
            ->set($db->quoteName('ip_hash') . ' = ' . $db->quote(''))
            ->whereIn($db->quoteName('id'), $ids)
            ->bind(':name', $anonymous);

        $db->setQuery($query)->execute();

        $app->enqueueMessage(Text::_('COM_JCCOMMENTS_PERSONAL_DATA_REMOVED'), 'message');

        $this->setRedirect(Route::_('index.php?option=com_jccomments&view=comments', false));
    }

    public function resetFilters(): void
    {
        $app = Factory::getApplication();

        $app->setUserState('com_jccomments.comments.filter.search', '');
        $app->setUserState('com_jccomments.comments.filter.state', '');
        $app->setUserState('com_jccomments.comments.filter.article_id', '');
        $app->setUserState('com_jccomments.comments.limitstart', 0);

        $this->setRedirect(Route::_('index.php?option=com_jccomments&view=comments', false));
    }

    private function changeState(int $state): void
    {
        $this->checkToken();

        $app = Factory::getApplication();
        $db  = Factory::getContainer()->get('DatabaseDriver');

        $ids = $app->getInput()->post->get('cid', [], 'array');
        $ids = array_values(array_filter(array_map('intval', $ids)));

        if (!$ids) {
            $app->enqueueMessage(Text::_('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'), 'warning');
            $this->setRedirect(Route::_('index.php?option=com_jccomments&view=comments', false));

            return;
        }

        $commentsForNotify = [];

        if ($state === 1) {
            $commentsForNotify = $this->getCommentsForSubscriberNotification($ids);
        }

        $query = $db->getQuery(true)
            ->update($db->quoteName('#__jccomments_comments'))
            ->set($db->quoteName('state') . ' = :state')
            ->whereIn($db->quoteName('id'), $ids)
            ->bind(':state', $state);

        $db->setQuery($query)->execute();

        $app->enqueueMessage(Text::_('COM_JCCOMMENTS_STATE_CHANGED'), 'message');

        if ($state === 1 && $commentsForNotify) {
            $sent = 0;

            foreach ($commentsForNotify as $comment) {
                try {
                    $sent += $this->sendSubscribersNotification($comment);
                } catch (\Throwable $e) {
                }
            }

            if ($sent > 0) {
                $app->enqueueMessage(
                    Text::sprintf('COM_JCCOMMENTS_SUBSCRIBER_NOTIFICATIONS_SENT', $sent),
                    'message'
                );
            }
        }

        $this->setRedirect(Route::_('index.php?option=com_jccomments&view=comments', false));
    }

    private function getCommentsForSubscriberNotification(array $ids): array
    {
        $db = Factory::getContainer()->get('DatabaseDriver');

        $query = $db->getQuery(true)
            ->select([
                'c.id',
                'c.article_id',
                'c.name',
                'c.email',
                'c.comment',
                'c.state',
                'a.title AS article_title',
            ])
            ->from($db->quoteName('#__jccomments_comments', 'c'))
            ->leftJoin(
                $db->quoteName('#__content', 'a') .
                ' ON a.id = c.article_id'
            )
            ->whereIn($db->quoteName('c.id'), $ids)
            ->where($db->quoteName('c.state') . ' <> 1');

        return $db->setQuery($query)->loadObjectList() ?: [];
    }

    private function sendSubscribersNotification(object $comment): int
    {
        $db = Factory::getContainer()->get('DatabaseDriver');

        $articleId   = (int) $comment->article_id;
        $commentId   = (int) $comment->id;
        $authorName  = (string) $comment->name;
        $authorEmail = (string) $comment->email;
        $commentText = (string) $comment->comment;

        $query = $db->getQuery(true)
            ->select($db->quoteName(['email', 'token']))
            ->from($db->quoteName('#__jccomments_subscriptions'))
            ->where($db->quoteName('article_id') . ' = :article_id')
            ->where($db->quoteName('state') . ' = 1')
            ->bind(':article_id', $articleId);

        $subscribers = $db->setQuery($query)->loadObjectList();

        if (!$subscribers) {
            return 0;
        }

        $config   = Factory::getConfig();
        $siteName = (string) $config->get('sitename');

        $subject = Text::sprintf('COM_JCCOMMENTS_SUBSCRIBER_EMAIL_SUBJECT', $siteName);

        $sent = 0;

        foreach ($subscribers as $subscriber) {
            $subscriberEmail = (string) $subscriber->email;

            if ($subscriberEmail === '') {
                continue;
            }

            if ($authorEmail !== '' && strtolower($subscriberEmail) === strtolower($authorEmail)) {
                continue;
            }

            $commentUrl = Uri::root()
                . 'index.php?option=com_content&view=article&id='
                . $articleId
                . '#jc-comment-'
                . $commentId;

            $unsubscribeUrl = Uri::root()
                . 'index.php?option=com_jccomments&task=comment.unsubscribe&token='
                . urlencode((string) $subscriber->token);

            $body = Text::sprintf(
                'COM_JCCOMMENTS_SUBSCRIBER_EMAIL_BODY',
                $authorName,
                $commentText,
                $commentUrl,
                $unsubscribeUrl
            );

            if ($this->sendMail($subscriberEmail, $subject, $body)) {
                $sent++;
            }
        }

        return $sent;
    }

    private function sendMail(string $recipient, string $subject, string $body): bool
    {
        try {
            $config = Factory::getConfig();
            $mailer = Factory::getMailer();

            $mailer->setSender([
                (string) $config->get('mailfrom'),
                (string) $config->get('fromname'),
            ]);

            $mailer->addRecipient($recipient);
            $mailer->setSubject($subject);
            $mailer->setBody($body);
            $mailer->isHtml(false);

            return (bool) $mailer->send();
        } catch (\Throwable $e) {
            return false;
        }
    }
}