<?php

namespace Joomla\Component\Jccomments\Site\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Jccomments\Site\Helper\RulesHelper;

final class CommentController extends BaseController
{
    public function submit(): void
    {
        $this->checkToken();

        $app    = Factory::getApplication();
        $input  = $app->getInput();
        $db     = Factory::getContainer()->get('DatabaseDriver');
        $user   = $app->getIdentity();
        $params = ComponentHelper::getParams('com_jccomments');

        $isAjax = $input->getCmd('format') === 'json'
            || strtolower($input->server->getString('HTTP_X_REQUESTED_WITH')) === 'xmlhttprequest';

        $articleId = $input->post->getInt('article_id');
        $parentId  = $input->post->getInt('parent_id', 0);
        $name      = trim($input->post->getString('name', ''));
        $email     = trim($input->post->getString('email', ''));
        $comment   = trim($input->post->getString('comment', ''));
        $subscribe = $input->post->getInt('subscribe', 0);
        $return    = base64_decode($input->post->getBase64('return', ''), true);

        $redirect = $return ?: Route::_('index.php');

        try {
            if ($articleId <= 0 || $comment === '') {
                throw new \RuntimeException(Text::_('COM_JCCOMMENTS_ERROR_EMPTY_COMMENT'));
            }

            if ($user->guest && !(int) $params->get('allow_guests', 1)) {
                throw new \RuntimeException(Text::_('COM_JCCOMMENTS_ERROR_GUESTS_DISABLED'));
            }

            $query = $db->getQuery(true)
                ->select($db->quoteName(['id', 'catid', 'title']))
                ->from($db->quoteName('#__content'))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $articleId);

            $article = $db->setQuery($query)->loadObject();

            if (!$article) {
                throw new \RuntimeException(Text::_('COM_JCCOMMENTS_ERROR_ARTICLE_NOT_FOUND'));
            }

            $catid = (int) $article->catid;

            if (!RulesHelper::isAllowed($articleId, $catid, $params)) {
                throw new \RuntimeException(Text::_('COM_JCCOMMENTS_ERROR_COMMENTS_DISABLED'));
            }

            if ($parentId > 0) {
                $query = $db->getQuery(true)
                    ->select('COUNT(*)')
                    ->from($db->quoteName('#__jccomments_comments'))
                    ->where($db->quoteName('id') . ' = :id')
                    ->where($db->quoteName('article_id') . ' = :article_id')
                    ->where($db->quoteName('state') . ' = 1')
                    ->bind(':id', $parentId)
                    ->bind(':article_id', $articleId);

                if (!(int) $db->setQuery($query)->loadResult()) {
                    $parentId = 0;
                }
            }

            $remoteIp = $input->server->getString('REMOTE_ADDR', '');
            $ipHash   = hash('sha256', $remoteIp);

            $this->checkRateLimit($ipHash, $params);

            if (!$user->guest) {
                $name  = $user->name;
                $email = $user->email;
            }

            if ($name === '') {
                $name = Text::_('COM_JCCOMMENTS_GUEST');
            }

            $emailForSubscription = $email;

            if (!(int) $params->get('store_email', 1)) {
                $email = '';
            }

            $storedIpHash = (int) $params->get('store_ip_hash', 1) ? $ipHash : '';

            $moderation = (int) $params->get('moderation', 1);
            $state      = $moderation ? 0 : 1;
            $now        = Factory::getDate()->toSql();

            $columns = [
                'article_id',
                'catid',
                'parent_id',
                'user_id',
                'name',
                'email',
                'comment',
                'ip_hash',
                'state',
                'created',
            ];

            $values = [
                ':article_id',
                ':catid',
                ':parent_id',
                ':user_id',
                ':name',
                ':email',
                ':comment',
                ':ip_hash',
                ':state',
                ':created',
            ];

            $query = $db->getQuery(true)
                ->insert($db->quoteName('#__jccomments_comments'))
                ->columns($db->quoteName($columns))
                ->values(implode(',', $values))
                ->bind(':article_id', $articleId)
                ->bind(':catid', $catid)
                ->bind(':parent_id', $parentId)
                ->bind(':user_id', $user->id)
                ->bind(':name', $name)
                ->bind(':email', $email)
                ->bind(':comment', $comment)
                ->bind(':ip_hash', $storedIpHash)
                ->bind(':state', $state)
                ->bind(':created', $now);

            $db->setQuery($query)->execute();

            $commentId = (int) $db->insertid();

            if ($subscribe && $emailForSubscription !== '') {
                $this->saveSubscription($articleId, (int) $user->id, $name, $emailForSubscription);
            }

            $this->sendAdminNotification($commentId, $articleId, $name, $emailForSubscription, $comment, $state, $params);

            if ($state === 1) {
                $this->sendSubscribersNotification($articleId, $commentId, $name, $comment, $emailForSubscription);
            }

            $message = $state === 1
                ? Text::_('COM_JCCOMMENTS_COMMENT_ADDED')
                : Text::_('COM_JCCOMMENTS_COMMENT_WAITING_MODERATION');

            if ($isAjax) {
                echo new JsonResponse([
                    'success' => true,
                    'message' => $message,
                    'reload'  => true,
                ]);

                $app->close();
            }

            $app->enqueueMessage($message, 'message');
            $app->redirect($redirect);
        } catch (\Throwable $e) {
            if ($isAjax) {
                echo new JsonResponse(null, $e->getMessage(), true);
                $app->close();
            }

            $app->enqueueMessage($e->getMessage(), 'error');
            $app->redirect($redirect);
        }
    }

    public function like(): void
    {
        $this->checkToken();

        $app   = Factory::getApplication();
        $input = $app->getInput();
        $db    = Factory::getContainer()->get('DatabaseDriver');
        $user  = $app->getIdentity();

        try {
            $commentId = $input->post->getInt('comment_id');

            if ($commentId <= 0) {
                throw new \RuntimeException(Text::_('COM_JCCOMMENTS_ERROR_COMMENT_NOT_FOUND'));
            }

            $query = $db->getQuery(true)
                ->select($db->quoteName(['id', 'article_id']))
                ->from($db->quoteName('#__jccomments_comments'))
                ->where($db->quoteName('id') . ' = :id')
                ->where($db->quoteName('state') . ' = 1')
                ->bind(':id', $commentId);

            $comment = $db->setQuery($query)->loadObject();

            if (!$comment) {
                throw new \RuntimeException(Text::_('COM_JCCOMMENTS_ERROR_COMMENT_NOT_FOUND'));
            }

            $articleId = (int) $comment->article_id;
            $ipHash    = hash('sha256', $input->server->getString('REMOTE_ADDR', ''));

            $query = $db->getQuery(true)
                ->select($db->quoteName('id'))
                ->from($db->quoteName('#__jccomments_likes'))
                ->where($db->quoteName('comment_id') . ' = :comment_id')
                ->bind(':comment_id', $commentId);

            if (!$user->guest) {
                $query->where($db->quoteName('user_id') . ' = :user_id')
                    ->bind(':user_id', $user->id);
            } else {
                $query->where($db->quoteName('ip_hash') . ' = :ip_hash')
                    ->bind(':ip_hash', $ipHash);
            }

            $likeId = (int) $db->setQuery($query)->loadResult();

            if ($likeId > 0) {
                $query = $db->getQuery(true)
                    ->delete($db->quoteName('#__jccomments_likes'))
                    ->where($db->quoteName('id') . ' = :id')
                    ->bind(':id', $likeId);

                $db->setQuery($query)->execute();

                $liked = false;
            } else {
                $now = Factory::getDate()->toSql();

                $query = $db->getQuery(true)
                    ->insert($db->quoteName('#__jccomments_likes'))
                    ->columns($db->quoteName([
                        'comment_id',
                        'article_id',
                        'user_id',
                        'ip_hash',
                        'created',
                    ]))
                    ->values(':comment_id, :article_id, :user_id, :ip_hash, :created')
                    ->bind(':comment_id', $commentId)
                    ->bind(':article_id', $articleId)
                    ->bind(':user_id', $user->id)
                    ->bind(':ip_hash', $ipHash)
                    ->bind(':created', $now);

                $db->setQuery($query)->execute();

                $liked = true;
            }

            $query = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__jccomments_likes'))
                ->where($db->quoteName('comment_id') . ' = :comment_id')
                ->bind(':comment_id', $commentId);

            $count = (int) $db->setQuery($query)->loadResult();

            echo new JsonResponse([
                'success'    => true,
                'liked'      => $liked,
                'count'      => $count,
                'comment_id' => $commentId,
            ]);

            $app->close();
        } catch (\Throwable $e) {
            echo new JsonResponse(null, $e->getMessage(), true);
            $app->close();
        }
    }

    private function checkRateLimit(string $ipHash, $params): void
    {
        $countLimit = (int) $params->get('rate_limit_count', 3);
        $seconds    = (int) $params->get('rate_limit_seconds', 300);

        if ($countLimit <= 0 || $seconds <= 0) {
            return;
        }

        $db = Factory::getContainer()->get('DatabaseDriver');

        $threshold = gmdate('Y-m-d H:i:s', time() - $seconds);

        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__jccomments_comments'))
            ->where($db->quoteName('ip_hash') . ' = :ip_hash')
            ->where($db->quoteName('created') . ' >= :threshold')
            ->bind(':ip_hash', $ipHash)
            ->bind(':threshold', $threshold);

        $count = (int) $db->setQuery($query)->loadResult();

        if ($count >= $countLimit) {
            throw new \RuntimeException(Text::_('COM_JCCOMMENTS_ERROR_RATE_LIMIT'));
        }
    }

    private function saveSubscription(int $articleId, int $userId, string $name, string $email): void
    {
        $email = trim($email);

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $db    = Factory::getContainer()->get('DatabaseDriver');
        $token = hash('sha256', $articleId . '|' . $email . '|' . random_bytes(16));
        $now   = Factory::getDate()->toSql();

        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__jccomments_subscriptions'))
            ->where($db->quoteName('article_id') . ' = :article_id')
            ->where($db->quoteName('email') . ' = :email')
            ->bind(':article_id', $articleId)
            ->bind(':email', $email);

        if ((int) $db->setQuery($query)->loadResult() > 0) {
            return;
        }

        $query = $db->getQuery(true)
            ->insert($db->quoteName('#__jccomments_subscriptions'))
            ->columns($db->quoteName([
                'article_id',
                'user_id',
                'name',
                'email',
                'token',
                'state',
                'created',
            ]))
            ->values(':article_id, :user_id, :name, :email, :token, 1, :created')
            ->bind(':article_id', $articleId)
            ->bind(':user_id', $userId)
            ->bind(':name', $name)
            ->bind(':email', $email)
            ->bind(':token', $token)
            ->bind(':created', $now);

        $db->setQuery($query)->execute();
    }

    private function sendAdminNotification(
        int $commentId,
        int $articleId,
        string $name,
        string $email,
        string $comment,
        int $state,
        $params
    ): void {
        if (!(int) $params->get('notify_admin', 1)) {
            return;
        }

        $emailsRaw = trim((string) $params->get('notify_emails', ''));
        $emailsRaw = str_replace(["\r", "\n", ';'], ',', $emailsRaw);

        $emails = array_filter(array_map('trim', explode(',', $emailsRaw)));

        $config = Factory::getConfig();

        if (!$emails) {
            $emails[] = (string) $config->get('mailfrom');
        }

        $emails = array_values(array_unique(array_filter($emails)));

        if (!$emails) {
            return;
        }

        $siteName = (string) $config->get('sitename');

        $subject = Text::sprintf('COM_JCCOMMENTS_EMAIL_SUBJECT', $siteName);

        $body = Text::sprintf(
            'COM_JCCOMMENTS_EMAIL_BODY',
            $name,
            $email ?: '-',
            $articleId,
            $state ? Text::_('JPUBLISHED') : Text::_('JUNPUBLISHED'),
            $comment,
            Uri::root() . 'administrator/index.php?option=com_jccomments&task=comment.edit&id=' . $commentId
        );

        foreach ($emails as $recipient) {
            $this->sendMail($recipient, $subject, $body);
        }
    }

    private function sendSubscribersNotification(
        int $articleId,
        int $commentId,
        string $authorName,
        string $commentText,
        string $authorEmail = ''
    ): void {
        $db = Factory::getContainer()->get('DatabaseDriver');

        $query = $db->getQuery(true)
            ->select($db->quoteName(['email', 'token']))
            ->from($db->quoteName('#__jccomments_subscriptions'))
            ->where($db->quoteName('article_id') . ' = :article_id')
            ->where($db->quoteName('state') . ' = 1')
            ->bind(':article_id', $articleId);

        $subscribers = $db->setQuery($query)->loadObjectList();

        if (!$subscribers) {
            return;
        }

        $config   = Factory::getConfig();
        $siteName = (string) $config->get('sitename');

        $subject = Text::sprintf('COM_JCCOMMENTS_SUBSCRIBER_EMAIL_SUBJECT', $siteName);

        foreach ($subscribers as $subscriber) {
            if ($authorEmail !== '' && strtolower($subscriber->email) === strtolower($authorEmail)) {
                continue;
            }

            $body = Text::sprintf(
                'COM_JCCOMMENTS_SUBSCRIBER_EMAIL_BODY',
                $authorName,
                $commentText,
                Uri::root() . 'index.php?option=com_content&view=article&id=' . $articleId . '#jc-comment-' . $commentId,
                Uri::root() . 'index.php?option=com_jccomments&task=comment.unsubscribe&token=' . $subscriber->token
            );

            $this->sendMail($subscriber->email, $subject, $body);
        }
    }

    public function unsubscribe(): void
    {
        $app   = Factory::getApplication();
        $input = $app->getInput();
        $db    = Factory::getContainer()->get('DatabaseDriver');

        $token = $input->getString('token', '');

        if ($token !== '') {
            $query = $db->getQuery(true)
                ->update($db->quoteName('#__jccomments_subscriptions'))
                ->set($db->quoteName('state') . ' = 0')
                ->where($db->quoteName('token') . ' = :token')
                ->bind(':token', $token);

            $db->setQuery($query)->execute();
        }

        $app->enqueueMessage(Text::_('COM_JCCOMMENTS_UNSUBSCRIBED'), 'message');
        $app->redirect(Uri::root());
    }

    private function sendMail(string $recipient, string $subject, string $body): void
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
            $mailer->send();
        } catch (\Throwable $e) {
        }
    }
}