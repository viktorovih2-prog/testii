<?php

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

$allowGuests   = (int) $params->get('allow_guests', 1);
$enableAjax    = (int) $params->get('enable_ajax', 1);
$enableReplies = (int) $params->get('enable_replies', 1);

$currentUrl = Uri::getInstance();

$tokenName = Factory::getApplication()->getSession()->getFormToken();

$doc = Factory::getApplication()->getDocument();

$jcIcon = static function (string $name): string {
    $icons = [
        'image' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 19V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2ZM8.5 11.5l2.5 3.01L14.5 10l4.5 6H5l3.5-4.5ZM8 8a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0Z"/></svg>',

        'quote' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7.17 6A5.17 5.17 0 0 0 2 11.17V18h8v-8H5.33A2.84 2.84 0 0 1 8.17 7.17V6h-1Zm11 0A5.17 5.17 0 0 0 13 11.17V18h8v-8h-4.67a2.84 2.84 0 0 1 2.84-2.83V6h-1Z"/></svg>',

        'list' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm4-2h13v2H8V5Zm-4 8a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm4-2h13v2H8v-2Zm-4 8a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm4-2h13v2H8v-2Z"/></svg>',

        'code' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.4 16.6 4.8 12l4.6-4.6L8 6l-6 6 6 6 1.4-1.4Zm5.2 0L19.2 12l-4.6-4.6L16 6l6 6-6 6-1.4-1.4ZM13.2 4 9.8 20h2l3.4-16h-2Z"/></svg>',
		
		'link' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3.9 12a5 5 0 0 1 5-5h4v2h-4a3 3 0 0 0 0 6h4v2h-4a5 5 0 0 1-5-5Zm6.1 1h4v-2h-4v2Zm1-6h4a5 5 0 0 1 0 10h-4v-2h4a3 3 0 0 0 0-6h-4V7Z"/></svg>',

        'calendar' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 2h2v2h6V2h2v2h3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h3V2Zm13 8H4v10h16V10ZM4 8h16V6H4v2Z"/></svg>',

        'heart' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7.5-4.35-10.2-8.7C-.3 8.9 1.35 4.5 5.25 4.05A5.4 5.4 0 0 1 12 7.2a5.4 5.4 0 0 1 6.75-3.15c3.9.45 5.55 4.85 3.45 8.25C19.5 16.65 12 21 12 21Z"/></svg>',
    ];

    return $icons[$name] ?? '';
};

$doc->addStyleDeclaration(<<<CSS
.jc-comments {
    margin-top: 30px;
    color: #333;
    font-size: 14px;
}

.jc-comments * {
    box-sizing: border-box;
}

.jc-comments-add-title,
.jc-comments-list-title {
    font-size: 18px;
    font-weight: 400;
    margin: 0 0 12px;
    color: #444;
}

.jc-comments-form-wrap {
    margin-bottom: 34px;
}

.jc-comments-editor {
    border: 1px solid #d8d2c8;
    border-radius: 3px;
    background: #fff;
    overflow: hidden;
    box-shadow: 0 1px 2px rgba(0,0,0,.03);
}

.jc-comments-toolbar {
    display: flex;
    align-items: center;
    gap: 2px;
    min-height: 38px;
    padding: 0 8px;
    background: #f1ece5;
    border-bottom: 1px solid #d8d2c8;
}

.jc-comments-toolbar button {
    width: 32px;
    height: 30px;
    border: 0;
    background: transparent;
    color: #5c554b;
    font-size: 14px;
    cursor: pointer;
    border-radius: 3px;
    line-height: 30px;
    text-align: center;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.jc-comments-toolbar button:hover {
    background: rgba(0,0,0,.08);
}

.jc-comments-toolbar .jc-bold {
    font-weight: 700;
}

.jc-comments-toolbar .jc-italic {
    font-style: italic;
}

.jc-comments-toolbar .jc-under {
    text-decoration: underline;
}

.jc-comments-toolbar .jc-strike {
    text-decoration: line-through;
}

.jc-comments-toolbar svg,
.jc-comment-date svg,
.jc-comment-like svg {
    display: inline-block;
    width: 15px;
    height: 15px;
    fill: currentColor;
    vertical-align: -2px;
}

.jc-comments-textarea {
    display: block;
    width: 100%;
    min-height: 170px;
    padding: 14px;
    border: 0;
    resize: vertical;
    outline: none;
    font-size: 15px;
    line-height: 1.55;
    color: #333;
    background: #fff;
}

.jc-comments-textarea::placeholder {
    color: #aaa;
}

.jc-comments-form-bottom {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-top: 18px;
}

.jc-comments-fields {
    display: flex;
    gap: 16px;
    flex: 1 1 auto;
}

.jc-comments-field {
    width: 210px;
    height: 38px;
    padding: 0 12px;
    border: 1px solid #ddd;
    border-radius: 2px;
    background: #fff;
    color: #444;
    outline: none;
}

.jc-comments-field::placeholder {
    color: #777;
}

.jc-comments-subscribe {
    display: flex;
    align-items: flex-start;
    gap: 7px;
    margin-left: auto;
    color: #666;
    font-size: 13px;
    line-height: 1.2;
    white-space: nowrap;
}

.jc-comments-subscribe input {
    margin-top: 2px;
}

.jc-comments-submit {
    height: 38px;
    padding: 0 22px;
    border: 0;
    border-radius: 2px;
    background: #48c76b;
    color: #fff;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 2px 4px rgba(72,199,107,.25);
}

.jc-comments-submit:hover {
    background: #3dbd60;
}

.jc-comments-messages {
    margin: 0 0 14px;
}

.jc-comments-list-title {
    padding-bottom: 10px;
    border-bottom: 1px solid #e3e3e3;
    margin-top: 0;
    margin-bottom: 18px;
}

.jc-comments-list {
    margin-top: 0;
}

.jc-comment {
    position: relative;
    display: flex;
    gap: 14px;
    margin-bottom: 22px;
}

.jc-comment-children {
    margin-top: 20px;
    margin-left: 0;
}

.jc-comment-level-1,
.jc-comment-level-2,
.jc-comment-level-3,
.jc-comment-level-4 {
    margin-left: 52px;
}

.jc-comment-avatar {
    flex: 0 0 44px;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: linear-gradient(135deg, #28e88b, #1fc4ff);
    color: #fff;
    font-size: 18px;
    line-height: 44px;
    text-align: center;
    font-weight: 600;
    text-transform: uppercase;
}

.jc-comment-body {
    flex: 1 1 auto;
    min-width: 0;
    padding-right: 40px;
}

.jc-comment-meta {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 8px;
}

.jc-comment-author {
    color: #222;
    font-weight: 700;
}

.jc-comment-date {
    color: #555;
    font-size: 13px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.jc-comment-date svg {
    color: #555;
}

.jc-comment-text {
    color: #333;
    font-size: 15px;
    line-height: 1.45;
}

.jc-comment-text p {
    margin: 0 0 8px;
}

.jc-comment-text code,
.jc-comment-text pre {
    display: block;
    padding: 10px;
    background: #f5f5f5;
    border: 1px solid #e0e0e0;
    border-radius: 3px;
    color: #333;
    white-space: pre-wrap;
}

.jc-comment-reply {
    display: inline-block;
    margin-top: 8px;
    padding: 0;
    border: 0;
    background: transparent;
    color: #9c5944;
    font-size: 13px;
    cursor: pointer;
}

.jc-comment-reply:hover {
    text-decoration: underline;
}

.jc-comment-like {
    position: absolute;
    top: 2px;
    right: 4px;
    color: #bbb;
    font-size: 13px;
    user-select: none;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    border: 0;
    background: transparent;
    cursor: pointer;
}

.jc-comment-like svg {
    color: #cfcfcf;
}

.jc-comment-like.is-liked svg,
.jc-comment-like:hover svg {
    color: #e74c3c;
}

.jc-bbcode-quote {
    margin: 10px 0;
    padding: 8px 12px;
    border-left: 3px solid #d8d2c8;
    background: #f8f6f2;
    color: #555;
}

.jc-bbcode-image {
    display: block;
    max-width: 100%;
    height: auto;
    margin: 10px 0;
    border-radius: 3px;
}

.jc-bbcode-list {
    margin: 8px 0 8px 22px;
}

.jc-reply-info {
    margin: 12px 0;
    padding: 8px 10px;
    background: #fff8e8;
    border: 1px solid #f0dfb8;
    color: #735b24;
    font-size: 13px;
}

.jc-cancel-reply {
    margin-left: 10px;
    padding: 0;
    border: 0;
    background: transparent;
    color: #9c5944;
    cursor: pointer;
}

.jc-comments-pagination {
    margin: 18px 0 26px;
}

.jc-comments-pagination a,
.jc-comments-pagination strong {
    display: inline-block;
    min-width: 28px;
    height: 28px;
    margin-right: 4px;
    padding: 0 8px;
    line-height: 28px;
    text-align: center;
    border-radius: 2px;
    text-decoration: none;
}

.jc-comments-pagination a {
    background: #f3f3f3;
    color: #555;
}

.jc-comments-pagination strong {
    background: #48c76b;
    color: #fff;
}

@media (max-width: 768px) {
    .jc-comments-form-bottom {
        display: block;
    }

    .jc-comments-fields {
        display: block;
    }

    .jc-comments-field {
        width: 100%;
        margin-bottom: 10px;
    }

    .jc-comments-subscribe {
        margin: 10px 0;
        white-space: normal;
    }

    .jc-comments-submit {
        width: 100%;
    }

    .jc-comment-level-1,
    .jc-comment-level-2,
    .jc-comment-level-3,
    .jc-comment-level-4 {
        margin-left: 24px;
    }
}
CSS);

$formatComment = static function (string $text): string {
    $codeBlocks = [];

    $text = preg_replace_callback('/\[code\](.*?)\[\/code\]/is', static function ($matches) use (&$codeBlocks) {
        $key = '%%JCCODE' . count($codeBlocks) . '%%';
        $codeBlocks[$key] = '<pre><code>' . htmlspecialchars($matches[1], ENT_QUOTES, 'UTF-8') . '</code></pre>';

        return $key;
    }, $text);

    $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

    $replacements = [
        '/\[b\](.*?)\[\/b\]/is' => '<strong>$1</strong>',
        '/\[i\](.*?)\[\/i\]/is' => '<em>$1</em>',
        '/\[u\](.*?)\[\/u\]/is' => '<u>$1</u>',
        '/\[s\](.*?)\[\/s\]/is' => '<s>$1</s>',
        '/\[quote\](.*?)\[\/quote\]/is' => '<blockquote class="jc-bbcode-quote">$1</blockquote>',
    ];

    foreach ($replacements as $pattern => $replacement) {
        $text = preg_replace($pattern, $replacement, $text);
    }

    $text = preg_replace_callback('/\[url\](https?:\/\/[^\s\[]+)\[\/url\]/i', static function ($matches) {
        $url = htmlspecialchars_decode($matches[1], ENT_QUOTES);

        return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="nofollow noopener noreferrer">'
            . htmlspecialchars($url, ENT_QUOTES, 'UTF-8')
            . '</a>';
    }, $text);

    $text = preg_replace_callback('/\[url=(https?:\/\/[^\]\s]+)\](.*?)\[\/url\]/is', static function ($matches) {
        $url   = htmlspecialchars_decode($matches[1], ENT_QUOTES);
        $label = $matches[2];

        return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="nofollow noopener noreferrer">'
            . $label
            . '</a>';
    }, $text);

    $text = preg_replace_callback('/\[img\](https?:\/\/[^\s\[]+)\[\/img\]/i', static function ($matches) {
        $url = htmlspecialchars_decode($matches[1], ENT_QUOTES);

        return '<img class="jc-bbcode-image" src="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" alt="" loading="lazy">';
    }, $text);

    $text = preg_replace('/\[list\](.*?)\[\/list\]/is', '<ul class="jc-bbcode-list">$1</ul>', $text);
    $text = preg_replace('/\[\*\]\s*(.*?)(?=(\[\*\]|<\/ul>))/is', '<li>$1</li>', $text);

    $text = nl2br($text);

    foreach ($codeBlocks as $key => $html) {
        $text = str_replace($key, $html, $text);
    }

    return $text;
};

$getInitial = static function (string $name): string {
    $name = trim($name);

    if ($name === '') {
        return '?';
    }

    if (function_exists('mb_substr')) {
        return mb_strtoupper(mb_substr($name, 0, 1));
    }

    return strtoupper(substr($name, 0, 1));
};

$getAvatarStyle = static function (string $name) use ($getInitial): string {
    $letter = $getInitial($name);

    $colors = [
        // Cyrillic
        'À' => ['#2ecc71', '#27ae60'],
        'Á' => ['#3498db', '#2980b9'],
        'Â' => ['#1abc9c', '#16a085'],
        'Ã' => ['#9b59b6', '#8e44ad'],
        'Ä' => ['#e67e22', '#d35400'],
        'Å' => ['#e74c3c', '#c0392b'],
        '¨' => ['#f1c40f', '#f39c12'],
        'Æ' => ['#34495e', '#2c3e50'],
        'Ç' => ['#00b894', '#00cec9'],
        'È' => ['#6c5ce7', '#a29bfe'],
        'É' => ['#fd79a8', '#e84393'],
        'Ê' => ['#0984e3', '#74b9ff'],
        'Ë' => ['#d63031', '#e17055'],
        'Ì' => ['#00cec9', '#0984e3'],
        'Í' => ['#55efc4', '#00b894'],
        'Î' => ['#fab1a0', '#e17055'],
        'Ï' => ['#81ecec', '#00cec9'],
        'Ð' => ['#a29bfe', '#6c5ce7'],
        'Ñ' => ['#ffeaa7', '#fdcb6e'],
        'Ò' => ['#ff7675', '#d63031'],
        'Ó' => ['#74b9ff', '#0984e3'],
        'Ô' => ['#fd79a8', '#d63031'],
        'Õ' => ['#636e72', '#2d3436'],
        'Ö' => ['#00cec9', '#6c5ce7'],
        '×' => ['#e84393', '#6c5ce7'],
        'Ø' => ['#2d3436', '#636e72'],
        'Ù' => ['#fdcb6e', '#e17055'],
        'Ú' => ['#b2bec3', '#636e72'],
        'Û' => ['#00b894', '#0984e3'],
        'Ü' => ['#a29bfe', '#fd79a8'],
        'Ý' => ['#ff9ff3', '#f368e0'],
        'Þ' => ['#48dbfb', '#0abde3'],
        'ß' => ['#1dd1a1', '#10ac84'],

        // Latin
        'A' => ['#2ecc71', '#27ae60'],
        'B' => ['#3498db', '#2980b9'],
        'C' => ['#1abc9c', '#16a085'],
        'D' => ['#9b59b6', '#8e44ad'],
        'E' => ['#e67e22', '#d35400'],
        'F' => ['#e74c3c', '#c0392b'],
        'G' => ['#f1c40f', '#f39c12'],
        'H' => ['#34495e', '#2c3e50'],
        'I' => ['#00b894', '#00cec9'],
        'J' => ['#6c5ce7', '#a29bfe'],
        'K' => ['#fd79a8', '#e84393'],
        'L' => ['#0984e3', '#74b9ff'],
        'M' => ['#d63031', '#e17055'],
        'N' => ['#00cec9', '#0984e3'],
        'O' => ['#55efc4', '#00b894'],
        'P' => ['#fab1a0', '#e17055'],
        'Q' => ['#81ecec', '#00cec9'],
        'R' => ['#a29bfe', '#6c5ce7'],
        'S' => ['#ffeaa7', '#fdcb6e'],
        'T' => ['#ff7675', '#d63031'],
        'U' => ['#74b9ff', '#0984e3'],
        'V' => ['#fd79a8', '#d63031'],
        'W' => ['#636e72', '#2d3436'],
        'X' => ['#00cec9', '#6c5ce7'],
        'Y' => ['#e84393', '#6c5ce7'],
        'Z' => ['#1dd1a1', '#10ac84'],

        '?' => ['#95a5a6', '#7f8c8d'],
    ];

    $pair = $colors[$letter] ?? null;

    if (!$pair) {
        // Fallback äëÿ ëþáûõ äðóãèõ ñèìâîëîâ.
        $hash = abs(crc32($letter));
        $hue1 = $hash % 360;
        $hue2 = ($hue1 + 35) % 360;

        return 'background: linear-gradient(135deg, hsl(' . $hue1 . ', 75%, 55%), hsl(' . $hue2 . ', 75%, 45%));';
    }

    return 'background: linear-gradient(135deg, ' . $pair[0] . ', ' . $pair[1] . ');';
};

$renderPagination = static function () use ($total, $limit, $limitstart, $currentUrl) {
    if ($total <= $limit) {
        return '';
    }

    $html = [];
    $html[] = '<nav class="jc-comments-pagination">';

    for ($start = 0, $page = 1; $start < $total; $start += $limit, $page++) {
        $uri = clone $currentUrl;
        $uri->setVar('jcclimitstart', $start);

        if ($start === $limitstart) {
            $html[] = '<strong>' . $page . '</strong>';
        } else {
            $html[] = '<a href="' . htmlspecialchars((string) $uri, ENT_QUOTES, 'UTF-8') . '#jc-comments">' . $page . '</a>';
        }
    }

    $html[] = '</nav>';

    return implode(' ', $html);
};

$renderComment = function ($comment, int $level = 0) use (
    &$renderComment,
    $enableReplies,
    $formatComment,
    $getInitial,
    $getAvatarStyle,
    $jcIcon
) {
    $level = min($level, 4);

    $html = [];

    $name = (string) $comment->name;

    $html[] = '<article class="jc-comment jc-comment-level-' . $level . '" id="jc-comment-' . (int) $comment->id . '">';

    $html[] = '<div class="jc-comment-avatar" style="' . $getAvatarStyle($name) . '">';
    $html[] = htmlspecialchars($getInitial($name), ENT_QUOTES, 'UTF-8');
    $html[] = '</div>';

    $html[] = '<div class="jc-comment-body">';

    $html[] = '<div class="jc-comment-meta">';
    $html[] = '<span class="jc-comment-author">' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</span>';

    $html[] = '<time class="jc-comment-date" datetime="' . htmlspecialchars($comment->created, ENT_QUOTES, 'UTF-8') . '">';
    $html[] = $jcIcon('calendar');
    $html[] = '<span>' . htmlspecialchars($comment->created, ENT_QUOTES, 'UTF-8') . '</span>';
    $html[] = '</time>';

    $html[] = '</div>';

    $html[] = '<div class="jc-comment-text">';
    $html[] = $formatComment((string) $comment->comment);
    $html[] = '</div>';

    if ($enableReplies) {
        $html[] = '<button type="button" class="jc-comment-reply" data-parent-id="' . (int) $comment->id . '">';
        $html[] = Text::_('PLG_CONTENT_JCCOMMENTS_REPLY');
        $html[] = '</button>';
    }
	
    if (!empty($comment->children)) {
        $html[] = '<div class="jc-comment-children">';

        foreach ($comment->children as $child) {
            $html[] = $renderComment($child, $level + 1);
        }

        $html[] = '</div>';
    }

    $html[] = '</div>';

    $likesCount = (int) ($comment->likes_count ?? 0);
    $likedClass = !empty($comment->liked_by_me) ? ' is-liked' : '';

    $html[] = '<button type="button" class="jc-comment-like' . $likedClass . '" data-comment-id="' . (int) $comment->id . '" title="' . Text::_('PLG_CONTENT_JCCOMMENTS_LIKE') . '">';
    $html[] = $jcIcon('heart');
    $html[] = '<span class="jc-comment-like-count">' . $likesCount . '</span>';
    $html[] = '</button>';

    $html[] = '</article>';

    return implode("\n", $html);
};

?>

<section class="jc-comments" id="jc-comments">

    <div class="jc-comments-form-wrap">
        <h3 class="jc-comments-add-title">
            <?php echo Text::_('PLG_CONTENT_JCCOMMENTS_ADD_COMMENT'); ?>
        </h3>

        <div class="jc-comments-messages" aria-live="polite"></div>

        <?php if ($user->guest && !$allowGuests) : ?>
            <p><?php echo Text::_('PLG_CONTENT_JCCOMMENTS_LOGIN_REQUIRED'); ?></p>
        <?php else : ?>
            <form
                class="jc-comments-form"
                method="post"
                action="<?php echo Route::_('index.php?option=com_jccomments&task=comment.submit' . ($enableAjax ? '&format=json' : '')); ?>"
                data-ajax="<?php echo $enableAjax ? '1' : '0'; ?>"
            >
                <input type="hidden" name="article_id" value="<?php echo (int) $articleId; ?>">
                <input type="hidden" name="parent_id" value="0">
                <input type="hidden" name="return" value="<?php echo base64_encode((string) Uri::getInstance()); ?>">

                <div class="jc-reply-info" style="display:none;">
                    <?php echo Text::_('PLG_CONTENT_JCCOMMENTS_REPLYING'); ?>
                    <button type="button" class="jc-cancel-reply">
                        <?php echo Text::_('PLG_CONTENT_JCCOMMENTS_CANCEL_REPLY'); ?>
                    </button>
                </div>

                <div class="jc-comments-editor">
                    <div class="jc-comments-toolbar">
                    <button type="button" class="jc-bold" data-jc-tag="b" title="<?php echo Text::_('PLG_CONTENT_JCCOMMENTS_TOOLBAR_BOLD'); ?>">B</button>

                    <button type="button" class="jc-italic" data-jc-tag="i" title="<?php echo Text::_('PLG_CONTENT_JCCOMMENTS_TOOLBAR_ITALIC'); ?>">I</button>

                    <button type="button" class="jc-under" data-jc-tag="u" title="<?php echo Text::_('PLG_CONTENT_JCCOMMENTS_TOOLBAR_UNDERLINE'); ?>">U</button>

                    <button type="button" class="jc-strike" data-jc-tag="s" title="<?php echo Text::_('PLG_CONTENT_JCCOMMENTS_TOOLBAR_STRIKE'); ?>">S</button>

                    <button type="button" data-jc-insert-image title="<?php echo Text::_('PLG_CONTENT_JCCOMMENTS_TOOLBAR_IMAGE'); ?>">
                        <?php echo $jcIcon('image'); ?>
                    </button>

                    <button type="button" data-jc-insert-quote title="<?php echo Text::_('PLG_CONTENT_JCCOMMENTS_TOOLBAR_QUOTE'); ?>">
                        <?php echo $jcIcon('quote'); ?>
                    </button>

                    <button type="button" data-jc-insert-list title="<?php echo Text::_('PLG_CONTENT_JCCOMMENTS_TOOLBAR_LIST'); ?>">
                        <?php echo $jcIcon('list'); ?>
                    </button>

                    <button type="button" data-jc-tag="code" title="<?php echo Text::_('PLG_CONTENT_JCCOMMENTS_TOOLBAR_CODE'); ?>">
                        <?php echo $jcIcon('code'); ?>
                    </button>

                    <button type="button" data-jc-insert-url title="<?php echo Text::_('PLG_CONTENT_JCCOMMENTS_TOOLBAR_LINK'); ?>">
                        <?php echo $jcIcon('link'); ?>
                    </button>
                </div>

                    <textarea
                        class="jc-comments-textarea"
                        name="comment"
                        rows="8"
                        required
                        placeholder="<?php echo Text::_('PLG_CONTENT_JCCOMMENTS_COMMENT_PLACEHOLDER'); ?>"
                    ></textarea>
                </div>

                <div class="jc-comments-form-bottom">
                    <?php if ($user->guest) : ?>
                        <div class="jc-comments-fields">
                            <input
                                class="jc-comments-field"
                                type="text"
                                name="name"
                                placeholder="<?php echo Text::_('PLG_CONTENT_JCCOMMENTS_NAME_OPTIONAL'); ?>"
                            >

                            <input
                                class="jc-comments-field"
                                type="email"
                                name="email"
                                placeholder="<?php echo Text::_('PLG_CONTENT_JCCOMMENTS_EMAIL_OPTIONAL'); ?>"
                            >
                        </div>
                    <?php endif; ?>

                    <label class="jc-comments-subscribe">
                        <input type="checkbox" name="subscribe" value="1">
                        <span><?php echo Text::_('PLG_CONTENT_JCCOMMENTS_SUBSCRIBE'); ?></span>
                    </label>

                    <button type="submit" class="jc-comments-submit">
                        <?php echo Text::_('PLG_CONTENT_JCCOMMENTS_SUBMIT'); ?>
                    </button>
                </div>

                <?php echo HTMLHelper::_('form.token'); ?>
            </form>
        <?php endif; ?>
    </div>

    <h3 class="jc-comments-list-title">
        <?php echo Text::_('PLG_CONTENT_JCCOMMENTS_TITLE'); ?>
    </h3>

    <?php if (!empty($commentsTree)) : ?>
        <div class="jc-comments-list">
            <?php foreach ($commentsTree as $comment) : ?>
                <?php echo $renderComment($comment); ?>
            <?php endforeach; ?>
        </div>
    <?php else : ?>
        <p><?php echo Text::_('PLG_CONTENT_JCCOMMENTS_NO_COMMENTS'); ?></p>
    <?php endif; ?>

    <?php echo $renderPagination(); ?>

</section>

<script>
document.addEventListener('click', async function (event) {
    const likeButton = event.target.closest('.jc-comment-like');

    if (likeButton) {
        event.preventDefault();

        const commentId = likeButton.dataset.commentId;
        const formData = new FormData();

        formData.append('comment_id', commentId);
        formData.append('<?php echo $tokenName; ?>', '1');

        try {
            const response = await fetch('<?php echo Route::_('index.php?option=com_jccomments&task=comment.like&format=json'); ?>', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const json = await response.json();

            if (json.success === true || json.data?.success === true) {
                const data = json.data || json;

                const countEl = likeButton.querySelector('.jc-comment-like-count');

                if (countEl) {
                    countEl.textContent = data.count;
                }

                if (data.liked) {
                    likeButton.classList.add('is-liked');
                } else {
                    likeButton.classList.remove('is-liked');
                }
            }
        } catch (e) {
            console.error(e);
        }

        return;
    }

    const toolbarButton = event.target.closest('.jc-comments-toolbar button');

    if (toolbarButton) {
        const form = toolbarButton.closest('.jc-comments-form');
        const textarea = form ? form.querySelector('.jc-comments-textarea') : null;

        if (!textarea) {
            return;
        }

        const tag = toolbarButton.dataset.jcTag;

        if (tag) {
            jcWrapTextarea(textarea, '[' + tag + ']', '[/' + tag + ']');
            return;
        }

        if (toolbarButton.hasAttribute('data-jc-insert-list')) {
            jcInsertTextarea(textarea, "\n[list]\n[*] \n[*] \n[/list]\n");
            return;
        }

        if (toolbarButton.hasAttribute('data-jc-insert-quote')) {
            jcWrapTextarea(textarea, '[quote]', '[/quote]');
            return;
        }

        if (toolbarButton.hasAttribute('data-jc-insert-image')) {
            const url = prompt('<?php echo addslashes(Text::_('PLG_CONTENT_JCCOMMENTS_PROMPT_IMAGE')); ?>');

            if (url) {
                jcInsertTextarea(textarea, '[img]' + url + '[/img]');
            }

            return;
        }

        if (toolbarButton.hasAttribute('data-jc-insert-url')) {
            const url = prompt('<?php echo addslashes(Text::_('PLG_CONTENT_JCCOMMENTS_PROMPT_LINK_URL')); ?>');

            if (!url) {
                return;
            }

            const label = prompt('<?php echo addslashes(Text::_('PLG_CONTENT_JCCOMMENTS_PROMPT_LINK_TEXT')); ?>') || url;

            jcInsertTextarea(textarea, '[url=' + url + ']' + label + '[/url]');

            return;
        }
    }

    const replyButton = event.target.closest('.jc-comment-reply');

    if (replyButton) {
        const form = document.querySelector('.jc-comments-form');
        const replyInfo = document.querySelector('.jc-reply-info');

        if (form) {
            form.querySelector('[name="parent_id"]').value = replyButton.dataset.parentId || 0;
            form.scrollIntoView({behavior: 'smooth', block: 'center'});

            if (replyInfo) {
                replyInfo.style.display = '';
            }
        }
    }

    if (event.target.closest('.jc-cancel-reply')) {
        const form = document.querySelector('.jc-comments-form');
        const replyInfo = document.querySelector('.jc-reply-info');

        if (form) {
            form.querySelector('[name="parent_id"]').value = 0;
        }

        if (replyInfo) {
            replyInfo.style.display = 'none';
        }
    }
});

function jcWrapTextarea(textarea, before, after) {
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const value = textarea.value;
    const selected = value.substring(start, end);

    textarea.value = value.substring(0, start) + before + selected + after + value.substring(end);
    textarea.focus();
    textarea.selectionStart = start + before.length;
    textarea.selectionEnd = start + before.length + selected.length;
}

function jcInsertTextarea(textarea, text) {
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const value = textarea.value;

    textarea.value = value.substring(0, start) + text + value.substring(end);
    textarea.focus();
    textarea.selectionStart = textarea.selectionEnd = start + text.length;
}

document.addEventListener('submit', async function (event) {
    const form = event.target.closest('.jc-comments-form');

    if (!form || form.dataset.ajax !== '1') {
        return;
    }

    event.preventDefault();

    const messages = document.querySelector('.jc-comments-messages');
    const formData = new FormData(form);

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const json = await response.json();

        if (json.success === true || json.data?.success === true) {
            if (messages) {
                messages.innerHTML = '<div class="alert alert-success">' + (json.data?.message || json.message || '') + '</div>';
            }

            setTimeout(function () {
                window.location.reload();
            }, 700);
        } else {
            const error = json.message || '<?php echo addslashes(Text::_('PLG_CONTENT_JCCOMMENTS_ERROR')); ?>';

            if (messages) {
                messages.innerHTML = '<div class="alert alert-danger">' + error + '</div>';
            }
        }
    } catch (e) {
        if (messages) {
            messages.innerHTML = '<div class="alert alert-danger"><?php echo addslashes(Text::_('PLG_CONTENT_JCCOMMENTS_ERROR')); ?></div>';
        }
    }
});
</script>
