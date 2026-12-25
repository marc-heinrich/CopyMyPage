<?php
declare(strict_types=1);

namespace Joomla\Plugin\Task\CopyMyPage\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\Plugin\Task\CopyMyPage\Mailing\Templates;

final class MailingpreviewField extends FormField
{
    protected $type = 'Mailingpreview';

    protected function getInput(): string
    {
        try {
            $params = [];
            foreach (array_keys(Templates::defaults()) as $key) {
                $params[$key] = $this->form->getField($key, 'params')->value;
            }
            $previews = (new Templates($params))->previews();
        } catch (\Throwable) {
            return Text::_('PLG_TASK_COPYMYPAGE_MAILING_TEMPLATE');
        }

        $output = '';
        foreach ($previews as $variant => $preview) {
            $label = Templates::escape(Text::_('PLG_TASK_COPYMYPAGE_MAILING_' . strtoupper($variant)));
            $html = str_replace('<head>', '<head><meta http-equiv="Content-Security-Policy" '
                . 'content="default-src \'none\'; img-src data:; style-src \'unsafe-inline\'">', $preview['html']);
            $output .= '<details><summary>' . $label . '</summary><p>' . Templates::escape($preview['subject']) . '</p>'
                . '<iframe title="' . $label . '" sandbox="" style="width:100%;height:650px;border:0" srcdoc="'
                . Templates::escape($html) . '"></iframe><pre style="white-space:pre-wrap">'
                . Templates::escape($preview['text']) . '</pre></details>';
        }

        return $output;
    }
}
