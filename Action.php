<?php

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

class AbnormalLinks_Action extends Widget_Abstract_Contents implements Widget_Interface_Do
{
    public function action()
    {
        $this->requireAdministrator();

        $action = isset($_GET['action']) ? trim($_GET['action']) : '';

        switch ($action) {
            case 'links':
                $this->outputJson($this->getLinks());
                break;

            case 'del':
                $this->requireProtectedPost();
                $ids = $this->collectLinkIds();

                if (empty($ids)) {
                    $this->outputJson(array(
                        'success' => false,
                        'message' => '未选择任何友情链接。',
                    ), 400);
                }

                $affectedRows = $this->markLinksAsInvalid($ids);
                $this->setManualStatusBulk($ids, 'invalid');

                $this->outputJson(array(
                    'success' => true,
                    'message' => '已将选中的友情链接设为失效。',
                    'affected' => $affectedRows,
                ));
                break;

            case 'mark':
                $this->requireProtectedPost();
                $this->handleManualMark();
                break;

            case 'clear-manual':
                $this->requireProtectedPost();

                if (!isset($_POST['confirm']) || trim($_POST['confirm']) !== '1') {
                    $this->outputJson(array(
                        'success' => false,
                        'message' => '缺少清空确认参数。',
                    ), 400);
                }

                $cleared = $this->clearManualStatuses();

                if ($cleared === false) {
                    $this->outputJson(array(
                        'success' => false,
                        'message' => '手动标记记录清空失败，请检查插件目录写入权限。',
                    ), 500);
                }

                $this->outputJson(array(
                    'success' => true,
                    'message' => $cleared > 0
                        ? '已清空 ' . $cleared . ' 条手动标记记录。'
                        : '当前没有需要清空的手动标记记录。',
                    'cleared' => $cleared,
                ));
                break;

            default:
                $this->outputJson(array(
                    'success' => false,
                    'message' => '未知操作。',
                ), 400);
        }
    }

    private function requireAdministrator()
    {
        $user = Typecho_Widget::widget('Widget_User');

        if (!$user->pass('administrator')) {
            $this->outputJson(array(
                'success' => false,
                'message' => '当前用户无权执行此操作。',
            ), 403);
        }
    }

    private function requireProtectedPost()
    {
        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : '';

        if ($method !== 'POST') {
            $this->outputJson(array(
                'success' => false,
                'message' => '该操作仅支持 POST 请求。',
            ), 405);
        }

        Helper::security()->protect();
    }

    private function handleManualMark()
    {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $status = isset($_POST['status']) ? trim($_POST['status']) : '';

        if ($id <= 0) {
            $this->outputJson(array(
                'success' => false,
                'message' => '缺少有效的友情链接编号。',
            ), 400);
        }

        switch ($status) {
            case 'normal':
            case 'abnormal':
                $this->setManualStatus($id, $status);
                $this->outputJson(array(
                    'success' => true,
                    'message' => $status === 'normal' ? '已标记为正常。' : '已标记为异常。',
                    'status' => $status,
                ));
                break;

            case 'invalid':
                $affected = $this->markLinksAsInvalid(array($id));
                $this->setManualStatus($id, 'invalid');
                $this->outputJson(array(
                    'success' => true,
                    'message' => '已设为失效。',
                    'status' => 'invalid',
                    'affected' => $affected,
                ));
                break;

            case 'remove':
                $affected = $this->removeLink($id);
                $this->removeManualStatus($id);
                $this->outputJson(array(
                    'success' => true,
                    'message' => '已移除该友情链接。',
                    'status' => 'remove',
                    'affected' => $affected,
                ));
                break;

            default:
                $this->outputJson(array(
                    'success' => false,
                    'message' => '不支持的标记操作。',
                ), 400);
        }
    }

    private function getLinks()
    {
        $db = Typecho_Db::get();
        $manualStatuses = $this->readManualStatuses();
        $rows = $db->fetchAll(
            $db->select()
                ->from('table.links')
                ->order('lid', Typecho_Db::SORT_ASC)
        );
        $links = array();

        foreach ($rows as $row) {
            if (!$this->isLinkActive($row)) {
                continue;
            }

            $id = intval($row['lid']);
            $manual = isset($manualStatuses[$id]) && is_array($manualStatuses[$id]) ? $manualStatuses[$id] : array();
            $links[] = array(
                'lid' => $id,
                'name' => isset($row['name']) ? $row['name'] : '',
                'url' => isset($row['url']) ? $row['url'] : '',
                'manualStatus' => isset($manual['status']) ? $manual['status'] : '',
                'manualUpdatedAt' => isset($manual['updatedAt']) ? $manual['updatedAt'] : '',
            );
        }

        return $links;
    }

    private function isLinkActive(array $row)
    {
        if (array_key_exists('state', $row)) {
            return intval($row['state']) === 1;
        }

        return !isset($row['sort']) || strtolower(trim($row['sort'])) !== 'others';
    }

    private function collectLinkIds()
    {
        $payload = '';

        if (isset($_POST['ids'])) {
            $payload = $_POST['ids'];
        } elseif (isset($_POST['data'])) {
            $payload = $_POST['data'];
        }

        $decoded = json_decode($payload, true);

        if (!is_array($decoded)) {
            return array();
        }

        $ids = array();

        foreach ($decoded as $id) {
            $id = intval($id);

            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    private function markLinksAsInvalid(array $ids)
    {
        $db = Typecho_Db::get();
        $affectedRows = 0;

        foreach ($ids as $id) {
            $row = $db->fetchRow(
                $db->select()
                    ->from('table.links')
                    ->where('lid = ?', intval($id))
                    ->limit(1)
            );

            if (!$row) {
                continue;
            }

            $values = array_key_exists('state', $row)
                ? array('state' => 0)
                : array('sort' => 'others');
            $query = $db->update('table.links')
                ->rows($values)
                ->where('lid = ?', intval($id));

            $affectedRows += intval($db->query($query));
        }

        return $affectedRows;
    }

    private function removeLink($id)
    {
        $db = Typecho_Db::get();
        $query = $db->delete('table.links')->where('lid = ?', intval($id));

        return intval($db->query($query));
    }

    private function getManualStatusFile()
    {
        return dirname(__FILE__) . DIRECTORY_SEPARATOR . 'manual_status.json';
    }

    private function readManualStatuses()
    {
        $path = $this->getManualStatusFile();

        if (!is_file($path)) {
            return array();
        }

        $content = @file_get_contents($path);

        if ($content === false || trim($content) === '') {
            return array();
        }

        $decoded = json_decode($content, true);

        return is_array($decoded) ? $decoded : array();
    }

    private function writeManualStatuses(array $statuses)
    {
        $path = $this->getManualStatusFile();
        $options = 0;

        if (defined('JSON_PRETTY_PRINT')) {
            $options |= JSON_PRETTY_PRINT;
        }

        if (defined('JSON_UNESCAPED_UNICODE')) {
            $options |= JSON_UNESCAPED_UNICODE;
        }

        if (defined('JSON_UNESCAPED_SLASHES')) {
            $options |= JSON_UNESCAPED_SLASHES;
        }

        return file_put_contents($path, json_encode($statuses, $options), LOCK_EX);
    }

    private function setManualStatus($id, $status)
    {
        $statuses = $this->readManualStatuses();
        $statuses[intval($id)] = array(
            'status' => $status,
            'updatedAt' => date('c'),
        );

        $this->writeManualStatuses($statuses);
    }

    private function setManualStatusBulk(array $ids, $status)
    {
        $statuses = $this->readManualStatuses();
        $updatedAt = date('c');

        foreach ($ids as $id) {
            $statuses[intval($id)] = array(
                'status' => $status,
                'updatedAt' => $updatedAt,
            );
        }

        $this->writeManualStatuses($statuses);
    }

    private function removeManualStatus($id)
    {
        $statuses = $this->readManualStatuses();
        $key = intval($id);

        if (isset($statuses[$key])) {
            unset($statuses[$key]);
            $this->writeManualStatuses($statuses);
        }
    }

    private function clearManualStatuses()
    {
        $path = $this->getManualStatusFile();

        if (!is_file($path)) {
            return 0;
        }

        $count = count($this->readManualStatuses());
        $written = @file_put_contents($path, '{}', LOCK_EX);

        return $written === 2 ? $count : false;
    }

    private function outputJson(array $payload, $statusCode = 200)
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=UTF-8');

            if (function_exists('http_response_code')) {
                http_response_code($statusCode);
            }
        }

        $options = 0;

        if (defined('JSON_UNESCAPED_UNICODE')) {
            $options |= JSON_UNESCAPED_UNICODE;
        }

        if (defined('JSON_UNESCAPED_SLASHES')) {
            $options |= JSON_UNESCAPED_SLASHES;
        }

        echo json_encode($payload, $options);
        exit;
    }
}
