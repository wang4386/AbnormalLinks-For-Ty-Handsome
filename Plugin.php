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
 * @version 1.1.0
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
    }

    public static function personalConfig(Typecho_Widget_Helper_Form $form)
    {
    }

    public static function render()
    {
    }
}
