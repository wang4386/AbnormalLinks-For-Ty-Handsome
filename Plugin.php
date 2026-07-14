<?php

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

/**
 * Handsome 主题友链巡检插件
 *
 * 仅适用于 Typecho Handsome 主题。进入插件页面后会自动拉取友情链接，管理员可手动启动逐条可达性检测。
 *
 * @package AbnormalLinks
 * @version 1.2.0
 * @author 倾城于你
 * @link https://qninq.cn/
 * @license MIT
 */
class AbnormalLinks_Plugin implements Typecho_Plugin_Interface
{
    public static function activate()
    {
        Helper::addAction('AbnormalLinks_action', 'AbnormalLinks_Action');
        Helper::addPanel(3, 'AbnormalLinks/Check.php', '友链巡检', '友链巡检', 'administrator');
    }

    public static function deactivate()
    {
        Helper::removeAction('AbnormalLinks_action');
        Helper::removePanel(3, 'AbnormalLinks/Check.php');
    }

    public static function config(Typecho_Widget_Helper_Form $form)
    {
        $options = Helper::options();

        try {
            $options->plugin('AbnormalLinks');
        } catch (Exception $e) {
            $defaults = array('timeoutSeconds' => 8);
            Helper::configPlugin('AbnormalLinks', $defaults);
            $options->{'plugin:AbnormalLinks'} = serialize($defaults);
        }

        $timeout = new Typecho_Widget_Helper_Form_Element_Text(
            'timeoutSeconds',
            null,
            '8',
            '巡检默认超时时间（秒）',
            '单条友链的预览与网络探测超时时间，可设置 1–60 秒，默认为 8 秒。'
        );
        $timeout->input->setAttribute('type', 'number');
        $timeout->input->setAttribute('min', '1');
        $timeout->input->setAttribute('max', '60');
        $timeout->input->setAttribute('step', '1');
        $timeout->input->setAttribute('class', 'w-20');
        $form->addInput(
            $timeout->addRule('required', '请填写巡检超时时间。')
                ->addRule(array('AbnormalLinks_Plugin', 'validateTimeout'), '巡检超时时间必须是 1–60 之间的整数。')
        );

        $clearButton = new Typecho_Widget_Helper_Form_Element_Submit(null, null, '清空手动标记记录');
        $clearButton->input->setAttribute('type', 'button');
        $clearButton->input->setAttribute('id', 'abnormal-links-clear-manual');
        $clearButton->input->setAttribute('class', 'btn');
        $form->addItem($clearButton);

        $clearStatus = new Typecho_Widget_Helper_Layout('p', array(
            'id' => 'abnormal-links-clear-manual-status',
            'class' => 'description',
        ));
        $clearStatus->html('清空后，所有友链将重新以自动巡检结果为准；已打开的巡检页面需要刷新。');
        $form->addItem($clearStatus);

        $clearUrl = Helper::security()->getIndex('/action/AbnormalLinks_action?action=clear-manual');
        $clearUrlJson = json_encode($clearUrl);
        $clearScript = new Typecho_Widget_Helper_Layout('script');
        $clearScript->html(<<<JS
(function() {
    var button = document.getElementById('abnormal-links-clear-manual');
    var status = document.getElementById('abnormal-links-clear-manual-status');

    if (!button || !status) {
        return;
    }

    if (!window.fetch) {
        button.disabled = true;
        status.textContent = '当前浏览器不支持安全清空操作，请使用最新版浏览器。';
        status.style.color = '#8b2431';
        return;
    }

    button.addEventListener('click', function() {
        if (!window.confirm('确认清空全部手动标记记录吗？此操作不会修改友链数据。')) {
            return;
        }

        button.disabled = true;
        status.textContent = '正在清空手动标记记录...';
        status.style.color = '';

        fetch({$clearUrlJson}, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
            },
            body: 'confirm=1'
        }).then(function(response) {
            return response.json().then(function(data) {
                return {
                    ok: response.ok,
                    data: data
                };
            });
        }).then(function(result) {
            if (!result.ok || !result.data || result.data.success !== true) {
                throw new Error(result.data && result.data.message ? result.data.message : '手动标记记录清空失败。');
            }

            status.textContent = (result.data.message || '手动标记记录已清空。') + ' 已打开的巡检页面请刷新。';
            status.style.color = '#176234';
        }).catch(function(error) {
            status.textContent = error.message || '手动标记记录清空失败。';
            status.style.color = '#8b2431';
        }).then(function() {
            button.disabled = false;
        });
    });
})();
JS
        );
        $form->addItem($clearScript);
    }

    public static function validateTimeout($value)
    {
        return filter_var($value, FILTER_VALIDATE_INT) !== false
            && intval($value) >= 1
            && intval($value) <= 60;
    }

    public static function personalConfig(Typecho_Widget_Helper_Form $form)
    {
    }

    public static function render()
    {
    }
}
