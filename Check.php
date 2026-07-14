<?php
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

include 'common.php';
include 'header.php';
include 'menu.php';

$user = Typecho_Widget::widget('Widget_User');
if (!$user->pass('administrator')) {
    die('当前用户无权访问此页面。');
}

$actionUrl = Helper::security()->getIndex('/action/AbnormalLinks_action');
$timeoutSeconds = 8;

try {
    $pluginOptions = Helper::options()->plugin('AbnormalLinks');

    if (isset($pluginOptions->timeoutSeconds)) {
        $timeoutSeconds = intval($pluginOptions->timeoutSeconds);
    }
} catch (Exception $e) {
}

if ($timeoutSeconds < 1 || $timeoutSeconds > 60) {
    $timeoutSeconds = 8;
}

$timeoutMilliseconds = $timeoutSeconds * 1000;
?>

<style type="text/css">
    .abnormal-links-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        margin: 12px 0 18px;
    }

    .abnormal-links-toolbar .description {
        margin: 0;
        color: #666;
    }

    .abnormal-links-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 400px;
        gap: 24px;
        align-items: start;
    }

    .abnormal-links-notice {
        display: none;
        margin-bottom: 16px;
        padding: 10px 12px;
        border: 1px solid #d9e5f6;
        border-radius: 6px;
        background: #f5f8fd;
        color: #264a7d;
    }

    .abnormal-links-notice.is-visible {
        display: block;
    }

    .abnormal-links-notice.is-error {
        border-color: #f0d1d6;
        background: #fff7f8;
        color: #8b2431;
    }

    .abnormal-links-table {
        width: 100%;
        border-collapse: collapse;
        background: #fff;
        table-layout: fixed;
    }

    .abnormal-links-table th,
    .abnormal-links-table td {
        padding: 10px 12px;
        border-bottom: 1px solid #ebeef3;
        vertical-align: top;
        word-break: break-word;
    }

    .abnormal-links-table th:nth-child(1),
    .abnormal-links-table td:nth-child(1) {
        width: 46px;
        text-align: center;
    }

    .abnormal-links-table th:nth-child(3),
    .abnormal-links-table td:nth-child(3) {
        width: 120px;
    }

    .abnormal-links-table th:nth-child(5),
    .abnormal-links-table td:nth-child(5) {
        width: 92px;
    }

    .abnormal-links-table tr.is-checking {
        background: #fafcff;
    }

    .abnormal-links-table tr.is-selected {
        background: #f3f8fd;
    }

    .abnormal-links-check {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 18px;
        height: 18px;
    }

    .abnormal-links-check input[type="checkbox"] {
        width: 16px;
        height: 16px;
        margin: 0;
        cursor: pointer;
        accent-color: #467b96;
        appearance: auto;
        -webkit-appearance: checkbox;
        opacity: 1;
        visibility: visible !important;
    }

    .abnormal-links-check-placeholder {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 16px;
        height: 16px;
        border-radius: 4px;
        background: #f3f4f6;
        color: #b6bec9;
        font-size: 12px;
        line-height: 1;
    }

    .abnormal-links-entry-button {
        display: block;
        width: 100%;
        padding: 8px 10px;
        margin: -8px -10px;
        border: 0;
        border-radius: 6px;
        background: transparent;
        color: #222;
        font-weight: 600;
        text-align: left;
        cursor: pointer;
        transition: background-color .15s ease, color .15s ease;
    }

    .abnormal-links-entry-button:hover,
    .abnormal-links-entry-button:focus {
        background: rgba(70, 123, 150, 0.08);
        color: #245ca6;
        outline: none;
    }

    .abnormal-links-entry-name {
        display: block;
    }

    .abnormal-links-entry-button.is-selected {
        color: #245ca6;
        background: rgba(70, 123, 150, 0.12);
    }

    .abnormal-links-url {
        margin-top: 4px;
        color: #666;
        font-size: 12px;
        line-height: 1.5;
    }

    .abnormal-links-link-text {
        display: inline-block;
        max-width: 100%;
        overflow-wrap: anywhere;
    }

    .abnormal-links-manual {
        margin-top: 6px;
        color: #666;
        font-size: 12px;
        line-height: 1.4;
    }

    .abnormal-links-status {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 12px;
        line-height: 1.6;
        color: #4b5563;
        background: #f3f4f6;
    }

    .abnormal-links-status.status-ok {
        color: #176234;
        background: #eaf8ef;
    }

    .abnormal-links-status.status-restricted {
        color: #7a4b00;
        background: #fff4dc;
    }

    .abnormal-links-status.status-invalid {
        color: #8b2431;
        background: #ffecee;
    }

    .abnormal-links-status.status-checking {
        color: #245ca6;
        background: #eaf3ff;
    }

    .abnormal-links-side {
        position: sticky;
        top: 18px;
    }

    .abnormal-links-summary {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 16px;
    }

    .abnormal-links-summary-item {
        padding: 12px;
        border: 1px solid #ebeef3;
        border-radius: 6px;
        background: #fff;
    }

    .abnormal-links-summary-label {
        display: block;
        color: #666;
        font-size: 12px;
        margin-bottom: 6px;
    }

    .abnormal-links-summary-value {
        display: block;
        color: #222;
        font-size: 20px;
        line-height: 1.2;
        font-weight: 600;
    }

    .abnormal-links-detail {
        border: 1px solid #ebeef3;
        border-radius: 6px;
        background: #fff;
        overflow: hidden;
    }

    .abnormal-links-detail-head {
        padding: 14px 14px 12px;
        border-bottom: 1px solid #ebeef3;
        background: #fafbfd;
    }

    .abnormal-links-detail-title {
        margin: 0;
        font-size: 16px;
        line-height: 1.4;
        color: #222;
        font-weight: 600;
    }

    .abnormal-links-detail-url {
        margin-top: 8px;
        color: #666;
        font-size: 12px;
        line-height: 1.5;
        word-break: break-all;
    }

    .abnormal-links-detail-open {
        margin-top: 10px;
    }

    .abnormal-links-detail-meta {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        padding: 14px;
        border-bottom: 1px solid #ebeef3;
    }

    .abnormal-links-detail-meta-item {
        padding: 10px 12px;
        border: 1px solid #ebeef3;
        border-radius: 6px;
        background: #fff;
    }

    .abnormal-links-detail-meta-label {
        display: block;
        color: #666;
        font-size: 12px;
        margin-bottom: 6px;
    }

    .abnormal-links-detail-meta-value {
        display: block;
        color: #222;
        font-size: 13px;
        line-height: 1.5;
    }

    .abnormal-links-detail-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        padding: 14px;
        border-bottom: 1px solid #ebeef3;
    }

    .abnormal-links-preview-head {
        padding: 12px 14px 10px;
        border-bottom: 1px solid #ebeef3;
    }

    .abnormal-links-preview-title {
        margin: 0;
        font-size: 14px;
        color: #222;
        font-weight: 600;
    }

    .abnormal-links-preview-url {
        margin-top: 6px;
        color: #666;
        font-size: 12px;
        line-height: 1.5;
        word-break: break-all;
    }

    .abnormal-links-preview-frame {
        position: relative;
        aspect-ratio: 16 / 10;
        min-height: 280px;
        background: #f6f8fb;
        overflow: hidden;
    }

    .abnormal-links-preview-shell,
    .abnormal-links-preview-shell iframe {
        display: block;
        width: 100%;
        height: 100%;
        border: 0;
        background: #fff;
    }

    .abnormal-links-preview-empty {
        display: flex;
        align-items: center;
        justify-content: center;
        height: 100%;
        padding: 24px;
        color: #666;
        text-align: center;
    }

    .abnormal-links-preview-note,
    .abnormal-links-detail-note {
        padding: 12px 14px;
        color: #666;
        font-size: 12px;
        line-height: 1.6;
        border-top: 1px solid #ebeef3;
    }

    .abnormal-links-preview-cache {
        position: absolute;
        left: -99999px;
        top: 0;
        width: 400px;
        height: 280px;
        overflow: hidden;
        opacity: 0.01;
        pointer-events: none;
    }

    .abnormal-links-empty {
        padding: 24px 12px;
        color: #666;
        text-align: center;
    }

    @media (max-width: 1280px) {
        .abnormal-links-layout {
            grid-template-columns: minmax(0, 1fr);
        }

        .abnormal-links-side {
            position: static;
        }
    }

    @media (max-width: 768px) {
        .abnormal-links-toolbar {
            gap: 8px;
        }

        .abnormal-links-toolbar .btn {
            flex: 1 1 calc(50% - 8px);
            min-width: 0;
        }

        .abnormal-links-toolbar .description {
            flex-basis: 100%;
            margin-top: 2px;
            font-size: 12px;
            line-height: 1.6;
        }

        .abnormal-links-summary {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .abnormal-links-detail-meta {
            grid-template-columns: minmax(0, 1fr);
        }

        .abnormal-links-detail-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .abnormal-links-detail-actions .btn,
        .abnormal-links-detail-open .btn {
            width: 100%;
            box-sizing: border-box;
        }

        .abnormal-links-preview-frame {
            min-height: 220px;
        }

        .abnormal-links-preview-cache {
            width: 320px;
            height: 220px;
        }

        .abnormal-links-table {
            display: block;
            background: transparent;
        }

        .abnormal-links-table thead {
            display: none;
        }

        .abnormal-links-table tbody {
            display: block;
        }

        .abnormal-links-table tr {
            display: grid;
            grid-template-columns: 28px minmax(0, 1fr);
            gap: 10px 12px;
            margin-bottom: 12px;
            padding: 12px;
            border: 1px solid #ebeef3;
            border-radius: 6px;
            background: #fff;
        }

        .abnormal-links-table td {
            display: block;
            padding: 0;
            border: 0;
            min-width: 0;
        }

        .abnormal-links-table td:nth-child(1) {
            width: auto;
            grid-column: 1;
            grid-row: 1 / span 4;
            padding-top: 2px;
        }

        .abnormal-links-table td:nth-child(2),
        .abnormal-links-table td:nth-child(3),
        .abnormal-links-table td:nth-child(4),
        .abnormal-links-table td:nth-child(5) {
            width: auto;
            grid-column: 2;
        }

        .abnormal-links-table td[data-label]::before {
            content: attr(data-label);
            display: block;
            margin-bottom: 4px;
            color: #666;
            font-size: 12px;
            line-height: 1.4;
        }

        .abnormal-links-table td:nth-child(2)::before {
            content: none;
        }

        .abnormal-links-entry-button {
            margin: -6px -8px;
            padding: 6px 8px;
        }

        .abnormal-links-check {
            width: 20px;
            height: 20px;
        }
    }

    @media (max-width: 480px) {
        .abnormal-links-toolbar .btn {
            flex-basis: 100%;
        }

        .abnormal-links-summary {
            grid-template-columns: minmax(0, 1fr);
        }

        .abnormal-links-detail-actions {
            grid-template-columns: minmax(0, 1fr);
        }

        .abnormal-links-preview-frame {
            min-height: 190px;
        }

        .abnormal-links-preview-cache {
            width: 280px;
            height: 190px;
        }

        .abnormal-links-detail-head,
        .abnormal-links-detail-meta,
        .abnormal-links-detail-actions,
        .abnormal-links-preview-head,
        .abnormal-links-preview-note,
        .abnormal-links-detail-note {
            padding-left: 12px;
            padding-right: 12px;
        }
    }
</style>

<div class="main">
    <div class="body container">
        <div class="typecho-page-title">
            <h2>友链巡检</h2>
        </div>

        <div id="abnormal-links-notice" class="abnormal-links-notice" role="status" aria-live="polite"></div>

        <div class="abnormal-links-toolbar">
            <button id="abnormal-links-check" class="btn primary" type="button" disabled>开始检测</button>
            <button id="abnormal-links-stop" class="btn" type="button" disabled>停止</button>
            <button id="abnormal-links-select-issues" class="btn" type="button" disabled>选中待确认/异常项</button>
            <button id="abnormal-links-disable" class="btn" type="button" disabled>批量设为失效</button>
            <p class="description">进入页面后仅自动拉取友情链接。点击“开始检测”后会在当前浏览器环境中逐条真实访问，检测完成后可回看每条站点的最终预览帧。</p>
        </div>

        <div class="abnormal-links-layout">
            <div>
                <table class="abnormal-links-table">
                    <thead>
                        <tr>
                            <th><input id="abnormal-links-select-all" type="checkbox" aria-label="全选待处理项"></th>
                            <th>友情链接</th>
                            <th>检测结果</th>
                            <th>说明</th>
                            <th>耗时</th>
                        </tr>
                    </thead>
                    <tbody id="abnormal-links-tbody">
                        <tr>
                            <td colspan="5" class="abnormal-links-empty">正在拉取友情链接...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <aside class="abnormal-links-side">
                <div class="abnormal-links-summary">
                    <div class="abnormal-links-summary-item">
                        <span class="abnormal-links-summary-label">总数</span>
                        <span id="summary-total" class="abnormal-links-summary-value">0</span>
                    </div>
                    <div class="abnormal-links-summary-item">
                        <span class="abnormal-links-summary-label">已检测</span>
                        <span id="summary-checked" class="abnormal-links-summary-value">0</span>
                    </div>
                    <div class="abnormal-links-summary-item">
                        <span class="abnormal-links-summary-label">正常</span>
                        <span id="summary-ok" class="abnormal-links-summary-value">0</span>
                    </div>
                    <div class="abnormal-links-summary-item">
                        <span class="abnormal-links-summary-label">异常/待确认</span>
                        <span id="summary-issue" class="abnormal-links-summary-value">0</span>
                    </div>
                </div>

                <div class="abnormal-links-detail">
                    <div class="abnormal-links-detail-head">
                        <p class="abnormal-links-detail-title" id="detail-title">选择一条友情链接</p>
                        <div class="abnormal-links-detail-url" id="detail-url">点左侧列表可查看单条站点的最终留存预览。</div>
                        <div class="abnormal-links-detail-open">
                            <a id="detail-open-link" class="btn" href="javascript:void(0);" target="_blank" rel="noopener noreferrer" aria-disabled="true">打开原站</a>
                        </div>
                    </div>

                    <div class="abnormal-links-detail-meta">
                        <div class="abnormal-links-detail-meta-item">
                            <span class="abnormal-links-detail-meta-label">当前状态</span>
                            <span class="abnormal-links-detail-meta-value" id="detail-status">-</span>
                        </div>
                        <div class="abnormal-links-detail-meta-item">
                            <span class="abnormal-links-detail-meta-label">人工标记</span>
                            <span class="abnormal-links-detail-meta-value" id="detail-manual">未标记</span>
                        </div>
                        <div class="abnormal-links-detail-meta-item">
                            <span class="abnormal-links-detail-meta-label">留存预览</span>
                            <span class="abnormal-links-detail-meta-value" id="detail-preview-state">尚无留存预览</span>
                        </div>
                        <div class="abnormal-links-detail-meta-item">
                            <span class="abnormal-links-detail-meta-label">检测耗时</span>
                            <span class="abnormal-links-detail-meta-value" id="detail-duration">-</span>
                        </div>
                    </div>

                    <div class="abnormal-links-detail-actions">
                        <button id="detail-mark-normal" class="btn" type="button" disabled>标记正常</button>
                        <button id="detail-mark-abnormal" class="btn" type="button" disabled>标记异常</button>
                        <button id="detail-mark-invalid" class="btn" type="button" disabled>设为失效</button>
                        <button id="detail-remove" class="btn" type="button" disabled>移除</button>
                    </div>

                    <div class="abnormal-links-preview-head">
                        <p class="abnormal-links-preview-title" id="abnormal-links-preview-title">最终留存预览</p>
                        <div class="abnormal-links-preview-url" id="abnormal-links-preview-url">等待开始检测</div>
                    </div>

                    <div class="abnormal-links-preview-frame" id="abnormal-links-preview-frame">
                        <div class="abnormal-links-preview-empty">留存预览会在这里显示。浏览器对跨域 iframe 的限制下，无法生成像素级截图时，会保留最终预览帧或显示占位说明。</div>
                    </div>

                    <div class="abnormal-links-preview-note" id="detail-preview-note">尚未选择友情链接。</div>
                    <div class="abnormal-links-detail-note" id="detail-result-note">检测说明会在这里显示。</div>
                </div>
            </aside>
        </div>

        <div id="abnormal-links-preview-cache" class="abnormal-links-preview-cache" aria-hidden="true"></div>
    </div>
</div>

<script type="text/javascript">
    (function() {
        var config = {
            actionUrl: <?php echo json_encode($actionUrl); ?>,
            frameTimeoutMs: <?php echo intval($timeoutMilliseconds); ?>,
            fetchTimeoutMs: <?php echo intval($timeoutMilliseconds); ?>,
            pauseMs: 250
        };

        var state = {
            links: [],
            loading: false,
            running: false,
            hasRun: false,
            stopRequested: false,
            currentIndex: -1,
            selectedIndex: -1,
            visiblePreviewKey: ''
        };

        var noticeEl = document.getElementById('abnormal-links-notice');
        var tbodyEl = document.getElementById('abnormal-links-tbody');
        var previewTitleEl = document.getElementById('abnormal-links-preview-title');
        var previewUrlEl = document.getElementById('abnormal-links-preview-url');
        var previewFrameEl = document.getElementById('abnormal-links-preview-frame');
        var previewCacheEl = document.getElementById('abnormal-links-preview-cache');
        var checkButtonEl = document.getElementById('abnormal-links-check');
        var stopButtonEl = document.getElementById('abnormal-links-stop');
        var selectIssuesButtonEl = document.getElementById('abnormal-links-select-issues');
        var disableButtonEl = document.getElementById('abnormal-links-disable');
        var selectAllEl = document.getElementById('abnormal-links-select-all');
        var summaryTotalEl = document.getElementById('summary-total');
        var summaryCheckedEl = document.getElementById('summary-checked');
        var summaryOkEl = document.getElementById('summary-ok');
        var summaryIssueEl = document.getElementById('summary-issue');
        var detailTitleEl = document.getElementById('detail-title');
        var detailUrlEl = document.getElementById('detail-url');
        var detailOpenLinkEl = document.getElementById('detail-open-link');
        var detailStatusEl = document.getElementById('detail-status');
        var detailManualEl = document.getElementById('detail-manual');
        var detailPreviewStateEl = document.getElementById('detail-preview-state');
        var detailDurationEl = document.getElementById('detail-duration');
        var detailPreviewNoteEl = document.getElementById('detail-preview-note');
        var detailResultNoteEl = document.getElementById('detail-result-note');
        var detailMarkNormalEl = document.getElementById('detail-mark-normal');
        var detailMarkAbnormalEl = document.getElementById('detail-mark-abnormal');
        var detailMarkInvalidEl = document.getElementById('detail-mark-invalid');
        var detailRemoveEl = document.getElementById('detail-remove');

        document.addEventListener('DOMContentLoaded', function() {
            if (!window.fetch || !window.Promise || !window.URL) {
                setNotice('当前浏览器缺少检测所需的现代接口，请换一个新一点的浏览器再试。', true);
                previewUrlEl.textContent = '当前浏览器不支持检测。';
                tbodyEl.innerHTML = '<tr><td colspan="5" class="abnormal-links-empty">当前浏览器不支持本插件的巡检能力。</td></tr>';
                return;
            }

            bindEvents();
            loadLinks();
        });

        function bindEvents() {
            checkButtonEl.addEventListener('click', function() {
                if (state.loading || state.running || !state.links.length) {
                    return;
                }

                resetCheckResults();
                runChecks();
            });

            stopButtonEl.addEventListener('click', function() {
                state.stopRequested = true;
                stopButtonEl.disabled = true;
                setNotice('本轮会在当前链接检测完成后停止。');
            });

            selectIssuesButtonEl.addEventListener('click', function() {
                selectSelectableLinks(true);
            });

            disableButtonEl.addEventListener('click', markSelectedLinksInvalid);

            selectAllEl.addEventListener('change', function(event) {
                var selectable = state.links.filter(function(link) {
                    return isLinkSelectable(link);
                });

                selectable.forEach(function(link) {
                    link.selected = event.target.checked;
                });

                renderTable();
            });

            detailMarkNormalEl.addEventListener('click', function() {
                sendSelectedLinkAction('normal');
            });

            detailMarkAbnormalEl.addEventListener('click', function() {
                sendSelectedLinkAction('abnormal');
            });

            detailMarkInvalidEl.addEventListener('click', function() {
                sendSelectedLinkAction('invalid', '确认要将这条友情链接设为失效吗？设为失效后它会从当前列表移除。');
            });

            detailRemoveEl.addEventListener('click', function() {
                sendSelectedLinkAction('remove', '确认要彻底移除这条友情链接吗？此操作会删除该友链记录。');
            });

            tbodyEl.addEventListener('change', function(event) {
                if (!event.target || !event.target.matches('input[data-role="row-select"]')) {
                    return;
                }

                var index = parseInt(event.target.getAttribute('data-index'), 10);

                if (!isNaN(index) && state.links[index]) {
                    state.links[index].selected = event.target.checked;
                    renderSelectionState();
                }
            });

            tbodyEl.addEventListener('click', function(event) {
                var trigger = findClosestRole(event.target, 'select-link');

                if (!trigger) {
                    return;
                }

                var index = parseInt(trigger.getAttribute('data-index'), 10);

                if (!isNaN(index)) {
                    event.preventDefault();
                    selectLink(index);
                }
            });

            window.addEventListener('beforeunload', function() {
                state.stopRequested = true;
                moveVisiblePreviewBackToCache();
            });
        }

        function setNotice(message, isError) {
            noticeEl.textContent = message;
            noticeEl.className = 'abnormal-links-notice is-visible' + (isError ? ' is-error' : '');
        }

        function clearNotice() {
            noticeEl.textContent = '';
            noticeEl.className = 'abnormal-links-notice';
        }

        function getActionUrl(action) {
            var separator = config.actionUrl.indexOf('?') === -1 ? '?' : '&';

            return config.actionUrl + separator + 'action=' + encodeURIComponent(action);
        }

        function clearPreviewCache() {
            moveVisiblePreviewBackToCache();
            previewCacheEl.innerHTML = '';
            state.visiblePreviewKey = '';
        }

        function loadLinks() {
            state.stopRequested = true;
            state.loading = true;
            state.running = false;
            state.hasRun = false;
            state.currentIndex = -1;
            state.selectedIndex = -1;
            state.links = [];
            selectAllEl.checked = false;
            clearPreviewCache();
            clearPreviewFrame('正在拉取友情链接...');
            previewTitleEl.textContent = '最终留存预览';
            previewUrlEl.textContent = '正在拉取友情链接...';
            tbodyEl.innerHTML = '<tr><td colspan="5" class="abnormal-links-empty">正在拉取友情链接...</td></tr>';
            clearNotice();
            renderSummary();
            renderSelectionState();
            renderDetailPanel();

            fetch(getActionUrl('links'), {
                credentials: 'same-origin'
            }).then(function(response) {
                if (!response.ok) {
                    throw new Error('友情链接列表拉取失败，状态码：' + response.status);
                }

                return response.json();
            }).then(function(data) {
                state.links = Array.isArray(data) ? data.map(function(item) {
                    return createLinkState(item);
                }) : [];

                state.loading = false;
                state.selectedIndex = state.links.length ? 0 : -1;
                renderTable();
                renderSummary();
                renderSelectionState();
                renderDetailPanel();

                if (!state.links.length) {
                    previewUrlEl.textContent = '当前没有可检测的友情链接。';
                    setNotice('没有找到可检测的友情链接。');
                    return;
                }

                previewUrlEl.textContent = '已拉取 ' + state.links.length + ' 条友情链接，等待开始检测。';
                setNotice('已拉取 ' + state.links.length + ' 条友情链接，点击“开始检测”即可巡检。');
            }).catch(function(error) {
                state.loading = false;
                state.links = [];
                tbodyEl.innerHTML = '<tr><td colspan="5" class="abnormal-links-empty">友情链接拉取失败，请稍后重试。</td></tr>';
                previewUrlEl.textContent = '未能拉取友情链接。';
                renderSummary();
                renderSelectionState();
                renderDetailPanel();
                setNotice(error.message || '友情链接拉取失败。', true);
            });
        }

        function createLinkState(item) {
            return {
                lid: parseInt(item.lid, 10) || 0,
                name: item.name || '(未命名)',
                rawUrl: item.url || '',
                normalizedUrl: normalizeUrl(item.url || ''),
                statusKey: 'pending',
                statusText: '等待检测',
                note: '等待开始检测。',
                durationText: '-',
                selected: false,
                previewKey: '',
                previewState: 'empty',
                previewNote: '尚无留存预览。',
                previewUpdatedAt: '',
                manualStatus: item.manualStatus || '',
                manualUpdatedAt: item.manualUpdatedAt || ''
            };
        }

        function resetCheckResults() {
            clearPreviewCache();
            state.currentIndex = -1;
            state.stopRequested = false;

            state.links.forEach(function(link) {
                link.statusKey = 'pending';
                link.statusText = '等待检测';
                link.note = '等待开始检测。';
                link.durationText = '-';
                link.selected = false;
                link.previewKey = '';
                link.previewState = 'empty';
                link.previewNote = '尚无留存预览。';
                link.previewUpdatedAt = '';
            });

            renderTable();
            renderSummary();
            renderSelectionState();
            renderDetailPanel();
        }

        async function runChecks() {
            if (state.loading || state.running || !state.links.length) {
                return;
            }

            state.running = true;
            state.hasRun = true;
            state.stopRequested = false;
            clearNotice();
            renderSelectionState();
            renderTable();
            renderDetailPanel();
            setNotice('开始逐条模拟访问友情链接，请保持当前页面打开。');

            for (var index = 0; index < state.links.length; index++) {
                if (state.stopRequested) {
                    break;
                }

                state.currentIndex = index;
                await inspectLinkAt(index);
                renderTable();
                renderSummary();
                renderSelectionState();
                renderDetailPanel();

                if (!state.stopRequested) {
                    await sleep(config.pauseMs);
                }
            }

            state.running = false;
            state.currentIndex = -1;
            renderTable();
            renderSummary();
            renderSelectionState();
            renderDetailPanel();

            var issueCount = countIssues();
            if (state.stopRequested) {
                previewUrlEl.textContent = '检测已停止。';
                setNotice('检测已停止，已完成 ' + countChecked() + ' / ' + state.links.length + ' 条。');
            } else {
                previewUrlEl.textContent = '本轮检测已完成。';
                setNotice('检测完成：共 ' + state.links.length + ' 条，正常 ' + countOk() + ' 条，异常/待确认 ' + issueCount + ' 条。');
            }
        }

        async function inspectLinkAt(index) {
            var link = state.links[index];
            link.statusKey = 'checking';
            link.statusText = '检测中';
            link.note = '正在用预览窗模拟访问。';
            link.durationText = '-';
            link.selected = false;
            link.previewNote = '正在生成最终留存预览。';
            renderTable();
            renderDetailPanel();

            var startedAt = Date.now();
            var result = await inspectLink(link);
            var duration = Date.now() - startedAt;

            link.statusKey = result.statusKey;
            link.statusText = result.statusText;
            link.note = result.note;
            link.durationText = duration + ' ms';
            link.previewNote = result.previewNote || link.previewNote;
            link.previewState = result.previewState || link.previewState;
            link.previewUpdatedAt = result.previewUpdatedAt || link.previewUpdatedAt;

            if (isLinkSelectable(link)) {
                link.selected = result.autoSelect === true;
            } else {
                link.selected = false;
            }
        }

        async function inspectLink(link) {
            if (!link.normalizedUrl) {
                cleanupStoredPreview(link);
                previewTitleEl.textContent = 'URL 格式异常';
                previewUrlEl.textContent = link.rawUrl || '(空地址)';
                clearPreviewFrame('该链接地址格式不合法，无法发起检测。');

                return {
                    statusKey: 'invalid',
                    statusText: 'URL 异常',
                    note: '链接地址格式不正确，建议直接核对后处理。',
                    previewState: 'unavailable',
                    previewNote: '地址格式异常，无法生成留存预览。',
                    autoSelect: true
                };
            }

            if (window.location.protocol === 'https:' && link.normalizedUrl.indexOf('http://') === 0) {
                cleanupStoredPreview(link);
                previewTitleEl.textContent = link.name;
                previewUrlEl.textContent = link.normalizedUrl;
                clearPreviewFrame('当前后台是 HTTPS，但目标链接是 HTTP，浏览器会拦截混合内容。');

                return {
                    statusKey: 'restricted',
                    statusText: '浏览器拦截',
                    note: 'HTTPS 后台页面无法直接嵌入 HTTP 站点，请人工确认该链接是否仍然可用。',
                    previewState: 'unavailable',
                    previewNote: '浏览器拦截了该站点的嵌入，无法留存最终预览。',
                    autoSelect: false
                };
            }

            previewTitleEl.textContent = '正在检测：' + link.name;
            previewUrlEl.textContent = link.normalizedUrl;

            var fetchPromise = probeWithFetch(link.normalizedUrl);
            var frameResult = await probeWithIframe(link);
            var fetchResult = await fetchPromise;

            return mergeProbeResults(frameResult, fetchResult);
        }

        function mergeProbeResults(frameResult, fetchResult) {
            if (frameResult.ok && fetchResult.ok) {
                return {
                    statusKey: 'ok',
                    statusText: '正常',
                    note: '预览窗已触发加载，浏览器网络探测也已完成。',
                    previewState: 'ready',
                    previewNote: '已保留该站点的最终预览帧，点击左侧列表可随时回看。',
                    previewUpdatedAt: new Date().toISOString(),
                    autoSelect: false
                };
            }

            if (frameResult.ok) {
                return {
                    statusKey: 'restricted',
                    statusText: '待确认',
                    note: '预览窗已触发加载，但浏览器网络探测失败，请打开原站人工确认。',
                    previewState: 'ready',
                    previewNote: '已保留预览帧，但网络探测未成功，不能据此确认链接有效。',
                    previewUpdatedAt: new Date().toISOString(),
                    autoSelect: false
                };
            }

            if (fetchResult.ok) {
                return {
                    statusKey: 'restricted',
                    statusText: '待确认',
                    note: '浏览器网络请求可达，但预览窗未完成加载，通常是站点拒绝被 iframe 嵌入或加载较慢。',
                    previewState: 'unavailable',
                    previewNote: '该站点可达，但浏览器未能留下可回看的最终预览帧。',
                    autoSelect: false
                };
            }

            return {
                statusKey: 'invalid',
                statusText: '疑似失效',
                note: '预览窗与浏览器网络探测都未成功，链接大概率已经失效或超时严重。',
                previewState: 'unavailable',
                previewNote: '无法生成留存预览，建议人工复核或直接处理。',
                autoSelect: true
            };
        }

        function probeWithIframe(link) {
            return new Promise(function(resolve) {
                moveVisiblePreviewBackToCache();
                previewFrameEl.innerHTML = '';

                var wrapper = document.createElement('div');
                wrapper.className = 'abnormal-links-preview-shell';

                var iframe = document.createElement('iframe');
                iframe.setAttribute('title', '友情链接探测窗');
                iframe.setAttribute('loading', 'eager');
                iframe.setAttribute('sandbox', 'allow-scripts');
                iframe.setAttribute('referrerpolicy', 'no-referrer');
                iframe.setAttribute('allow', "camera 'none'; geolocation 'none'; microphone 'none'; payment 'none'");

                var settled = false;
                var timeoutId = window.setTimeout(function() {
                    finish({
                        ok: false,
                        reason: 'timeout'
                    });
                }, config.frameTimeoutMs);

                iframe.addEventListener('load', function() {
                    finish({
                        ok: true,
                        reason: 'load'
                    });
                }, {
                    once: true
                });

                iframe.addEventListener('error', function() {
                    finish({
                        ok: false,
                        reason: 'error'
                    });
                }, {
                    once: true
                });

                iframe.src = appendCacheBuster(link.normalizedUrl);
                wrapper.appendChild(iframe);
                previewFrameEl.appendChild(wrapper);

                function finish(result) {
                    if (settled) {
                        return;
                    }

                    settled = true;
                    window.clearTimeout(timeoutId);

                    if (result.ok) {
                        storePreviewWrapper(link, wrapper);
                    } else if (wrapper.parentNode) {
                        wrapper.parentNode.removeChild(wrapper);
                    }

                    resolve(result);
                }
            });
        }

        function probeWithFetch(url) {
            return new Promise(function(resolve) {
                var controller = typeof AbortController === 'function' ? new AbortController() : null;
                var timeoutId = window.setTimeout(function() {
                    if (controller) {
                        controller.abort();
                    }

                    resolve({
                        ok: false,
                        reason: 'timeout'
                    });
                }, config.fetchTimeoutMs);

                var requestConfig = {
                    method: 'HEAD',
                    mode: 'no-cors',
                    cache: 'no-store',
                    credentials: 'omit',
                    referrerPolicy: 'no-referrer'
                };

                if (controller) {
                    requestConfig.signal = controller.signal;
                }

                fetch(appendCacheBuster(url), requestConfig).then(function() {
                    window.clearTimeout(timeoutId);
                    resolve({
                        ok: true,
                        reason: 'opaque'
                    });
                }).catch(function(error) {
                    window.clearTimeout(timeoutId);
                    resolve({
                        ok: false,
                        reason: error && error.name === 'AbortError' ? 'timeout' : 'network'
                    });
                });
            });
        }

        function storePreviewWrapper(link, wrapper) {
            cleanupStoredPreview(link);

            var key = 'preview-' + link.lid;
            wrapper.setAttribute('data-preview-key', key);
            previewCacheEl.appendChild(wrapper);

            link.previewKey = key;
            link.previewState = 'ready';
            link.previewUpdatedAt = new Date().toISOString();

            if (!state.running && getSelectedLink() && getSelectedLink().lid === link.lid) {
                renderSelectedPreview(link);
            }
        }

        function cleanupStoredPreview(link) {
            if (!link || !link.previewKey) {
                return;
            }

            var node = getPreviewNode(link.previewKey);

            if (node && node.parentNode) {
                node.parentNode.removeChild(node);
            }

            if (state.visiblePreviewKey === link.previewKey) {
                state.visiblePreviewKey = '';
            }

            link.previewKey = '';
        }

        function getPreviewNode(key) {
            if (!key) {
                return null;
            }

            var visibleNode = previewFrameEl.querySelector('[data-preview-key="' + key + '"]');
            if (visibleNode) {
                return visibleNode;
            }

            return previewCacheEl.querySelector('[data-preview-key="' + key + '"]');
        }

        function moveVisiblePreviewBackToCache() {
            if (!state.visiblePreviewKey) {
                return;
            }

            var node = previewFrameEl.querySelector('[data-preview-key="' + state.visiblePreviewKey + '"]');

            if (node) {
                previewCacheEl.appendChild(node);
            }

            state.visiblePreviewKey = '';
        }

        function clearPreviewFrame(message) {
            moveVisiblePreviewBackToCache();
            previewFrameEl.innerHTML = '<div class="abnormal-links-preview-empty">' + escapeHtml(message || '留存预览会在这里显示。') + '</div>';
        }

        function markSelectedLinksInvalid() {
            if (state.running) {
                setNotice('当前仍在检测中，请等待本轮结束或先停止。', true);
                return;
            }

            var selectedIds = state.links.filter(function(link) {
                return isLinkSelectable(link) && link.selected;
            }).map(function(link) {
                return link.lid;
            });

            if (!selectedIds.length) {
                setNotice('请先勾选需要设为失效的友情链接。', true);
                return;
            }

            if (!window.confirm('确认将选中的友情链接批量设为失效吗？')) {
                return;
            }

            disableButtonEl.disabled = true;

            fetch(getActionUrl('del'), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: 'ids=' + encodeURIComponent(JSON.stringify(selectedIds))
            }).then(function(response) {
                return response.json().then(function(data) {
                    return {
                        ok: response.ok,
                        data: data
                    };
                });
            }).then(function(result) {
                if (!result.ok || !result.data || result.data.success !== true) {
                    throw new Error(result.data && result.data.message ? result.data.message : '批量设置失效失败。');
                }

                removeLinksByIds(selectedIds);
                setNotice(result.data.message || '处理完成。');
            }).catch(function(error) {
                renderSelectionState();
                setNotice(error.message || '批量设置失效失败。', true);
            });
        }

        function sendSelectedLinkAction(action, confirmText) {
            var link = getSelectedLink();

            if (!link) {
                return;
            }

            if (state.running) {
                setNotice('检测进行中，暂时无法执行人工标记操作。', true);
                return;
            }

            if (confirmText && !window.confirm(confirmText)) {
                return;
            }

            setDetailButtonsDisabled(true);

            fetch(getActionUrl('mark'), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: 'id=' + encodeURIComponent(String(link.lid)) + '&status=' + encodeURIComponent(action)
            }).then(function(response) {
                return response.json().then(function(data) {
                    return {
                        ok: response.ok,
                        data: data
                    };
                });
            }).then(function(result) {
                if (!result.ok || !result.data || result.data.success !== true) {
                    throw new Error(result.data && result.data.message ? result.data.message : '操作失败。');
                }

                if (action === 'remove' || action === 'invalid') {
                    removeLinksByIds([link.lid]);
                } else {
                    link.manualStatus = action;
                    link.manualUpdatedAt = new Date().toISOString();
                    renderTable();
                    renderSummary();
                    renderSelectionState();
                    renderDetailPanel();
                }

                setNotice(result.data.message || '处理完成。');
            }).catch(function(error) {
                renderDetailPanel();
                setNotice(error.message || '操作失败。', true);
            });
        }

        function removeLinksByIds(ids) {
            var selectedLink = getSelectedLink();
            var selectedId = selectedLink ? selectedLink.lid : 0;
            var lookup = {};
            var nextLinks = [];
            var nextSelectedIndex = -1;

            ids.forEach(function(id) {
                lookup[String(id)] = true;
            });

            state.links.forEach(function(link) {
                if (lookup[String(link.lid)]) {
                    cleanupStoredPreview(link);
                    return;
                }

                nextLinks.push(link);
            });

            state.links = nextLinks;

            if (state.links.length) {
                if (selectedId) {
                    for (var index = 0; index < state.links.length; index++) {
                        if (state.links[index].lid === selectedId) {
                            nextSelectedIndex = index;
                            break;
                        }
                    }
                }

                if (nextSelectedIndex < 0) {
                    nextSelectedIndex = Math.min(state.selectedIndex, state.links.length - 1);
                }
            }

            state.selectedIndex = nextSelectedIndex;
            renderTable();
            renderSummary();
            renderSelectionState();
            renderDetailPanel();
        }

        function selectSelectableLinks(selected) {
            state.links.forEach(function(link) {
                if (isLinkSelectable(link)) {
                    link.selected = selected;
                }
            });

            renderTable();
        }

        function selectLink(index) {
            if (index < 0 || index >= state.links.length) {
                return;
            }

            state.selectedIndex = index;
            renderTable();
            renderDetailPanel();
        }

        function getSelectedLink() {
            if (state.selectedIndex < 0 || state.selectedIndex >= state.links.length) {
                return null;
            }

            return state.links[state.selectedIndex];
        }

        function renderTable() {
            if (!state.links.length) {
                tbodyEl.innerHTML = '<tr><td colspan="5" class="abnormal-links-empty">当前没有可检测的友情链接。</td></tr>';
                renderSelectionState();
                return;
            }

            var rows = state.links.map(function(link, index) {
                var checked = link.selected ? ' checked' : '';
                var inputDisabled = state.running ? ' disabled' : '';
                var rowClass = [];
                var href = link.normalizedUrl ? ' href="' + escapeHtml(link.normalizedUrl) + '" target="_blank" rel="noopener noreferrer"' : '';
                var displayStatus = getDisplayStatus(link);
                var manualText = getManualStatusText(link);
                var selectionCell = isLinkSelectable(link)
                    ? '<label class="abnormal-links-check"><input type="checkbox" data-role="row-select" data-index="' + index + '"' + checked + inputDisabled + '></label>'
                    : '<span class="abnormal-links-check-placeholder">-</span>';

                if (index === state.currentIndex) {
                    rowClass.push('is-checking');
                }

                if (index === state.selectedIndex) {
                    rowClass.push('is-selected');
                }

                return '' +
                    '<tr' + (rowClass.length ? ' class="' + rowClass.join(' ') + '"' : '') + '>' +
                        '<td>' + selectionCell + '</td>' +
                        '<td>' +
                            '<button type="button" class="abnormal-links-entry-button' + (index === state.selectedIndex ? ' is-selected' : '') + '" data-role="select-link" data-index="' + index + '">' +
                                '<span class="abnormal-links-entry-name">' + escapeHtml(link.name) + '</span>' +
                                '<span class="abnormal-links-url">' +
                                    '<span class="abnormal-links-link-text">' + escapeHtml(link.normalizedUrl || link.rawUrl || '(空地址)') + '</span>' +
                                '</span>' +
                                (manualText ? '<span class="abnormal-links-manual">' + escapeHtml(manualText) + '</span>' : '') +
                            '</button>' +
                        '</td>' +
                        '<td data-label="检测结果"><span class="abnormal-links-status ' + displayStatus.className + '">' + escapeHtml(displayStatus.text) + '</span></td>' +
                        '<td data-label="说明">' + escapeHtml(link.note) + '</td>' +
                        '<td data-label="耗时">' + escapeHtml(link.durationText) + '</td>' +
                    '</tr>';
            });

            tbodyEl.innerHTML = rows.join('');
            renderSelectionState();
        }

        function renderDetailPanel() {
            var link = getSelectedLink();
            var buttonsDisabled = !link || state.running;

            if (!link) {
                detailTitleEl.textContent = '选择一条友情链接';
                detailUrlEl.textContent = state.links.length ? '点左侧列表可查看单条站点的最终留存预览。' : '当前没有可展示的友情链接。';
                detailStatusEl.textContent = '-';
                detailManualEl.textContent = '未标记';
                detailPreviewStateEl.textContent = '尚无留存预览';
                detailDurationEl.textContent = '-';
                detailPreviewNoteEl.textContent = '尚未选择友情链接。';
                detailResultNoteEl.textContent = '检测说明会在这里显示。';
                previewTitleEl.textContent = '最终留存预览';
                previewUrlEl.textContent = state.running ? '检测中...' : '等待选择友情链接';
                clearPreviewFrame(state.links.length ? '点左侧列表查看单条站点的最终留存预览。' : '当前没有可展示的友情链接。');
                setDetailOpenLink(null);
                setDetailButtonsDisabled(true);
                return;
            }

            var displayStatus = getDisplayStatus(link);
            detailTitleEl.textContent = link.name;
            detailUrlEl.textContent = link.normalizedUrl || link.rawUrl || '(空地址)';
            detailStatusEl.innerHTML = '<span class="abnormal-links-status ' + displayStatus.className + '">' + escapeHtml(displayStatus.text) + '</span>';
            detailManualEl.textContent = getManualStatusText(link) || '未标记';
            detailPreviewStateEl.textContent = getPreviewStateText(link);
            detailDurationEl.textContent = link.durationText || '-';
            detailPreviewNoteEl.textContent = link.previewNote || '尚无留存预览。';
            detailResultNoteEl.textContent = link.note || '等待检测。';
            previewTitleEl.textContent = link.name;
            previewUrlEl.textContent = link.normalizedUrl || link.rawUrl || '(空地址)';
            setDetailOpenLink(link.normalizedUrl || '');
            setDetailButtonsDisabled(buttonsDisabled);
            renderSelectedPreview(link);
        }

        function setDetailOpenLink(url) {
            if (!url) {
                detailOpenLinkEl.setAttribute('href', 'javascript:void(0);');
                detailOpenLinkEl.setAttribute('aria-disabled', 'true');
                detailOpenLinkEl.className = 'btn';
                return;
            }

            detailOpenLinkEl.setAttribute('href', url);
            detailOpenLinkEl.setAttribute('aria-disabled', 'false');
            detailOpenLinkEl.className = 'btn primary';
        }

        function setDetailButtonsDisabled(disabled) {
            detailMarkNormalEl.disabled = disabled;
            detailMarkAbnormalEl.disabled = disabled;
            detailMarkInvalidEl.disabled = disabled;
            detailRemoveEl.disabled = disabled;
        }

        function renderSelectedPreview(link) {
            if (!link) {
                clearPreviewFrame('留存预览会在这里显示。');
                return;
            }

            if (state.running) {
                if (state.currentIndex === state.selectedIndex) {
                    return;
                }

                clearPreviewFrame('当前仍在检测中。该站点的留存预览会在检测完成后可查看。');
                return;
            }

            moveVisiblePreviewBackToCache();

            if (link.previewState === 'ready' && link.previewKey) {
                var node = getPreviewNode(link.previewKey);

                if (node) {
                    previewFrameEl.innerHTML = '';
                    previewFrameEl.appendChild(node);
                    state.visiblePreviewKey = link.previewKey;
                    return;
                }
            }

            clearPreviewFrame(link.previewNote || '该站点没有可展示的留存预览。');
        }

        function renderSelectionState() {
            var selectableCount = state.links.filter(function(link) {
                return isLinkSelectable(link);
            }).length;
            var selectedCount = state.links.filter(function(link) {
                return isLinkSelectable(link) && link.selected;
            }).length;

            disableButtonEl.disabled = state.running || selectedCount === 0;
            selectIssuesButtonEl.disabled = state.running || selectableCount === 0;
            stopButtonEl.disabled = !state.running;
            checkButtonEl.disabled = state.loading || state.running || state.links.length === 0;
            checkButtonEl.textContent = state.running ? '检测中...' : (state.hasRun ? '重新检测' : '开始检测');

            if (!selectableCount || state.running) {
                selectAllEl.checked = false;
                selectAllEl.indeterminate = false;
                selectAllEl.disabled = true;
                return;
            }

            selectAllEl.disabled = false;
            selectAllEl.checked = selectableCount > 0 && selectedCount === selectableCount;
            selectAllEl.indeterminate = selectedCount > 0 && selectedCount < selectableCount;
        }

        function renderSummary() {
            summaryTotalEl.textContent = String(state.links.length);
            summaryCheckedEl.textContent = String(countChecked());
            summaryOkEl.textContent = String(countOk());
            summaryIssueEl.textContent = String(countIssues());
        }

        function countChecked() {
            return state.links.filter(function(link) {
                return link.statusKey !== 'pending';
            }).length;
        }

        function countOk() {
            return state.links.filter(function(link) {
                return getSummaryBucket(link) === 'ok';
            }).length;
        }

        function countIssues() {
            return state.links.filter(function(link) {
                return getSummaryBucket(link) === 'issue';
            }).length;
        }

        function getSummaryBucket(link) {
            if (link.manualStatus === 'normal') {
                return 'ok';
            }

            if (link.manualStatus === 'abnormal') {
                return 'issue';
            }

            if (link.statusKey === 'ok') {
                return 'ok';
            }

            if (link.statusKey === 'restricted' || link.statusKey === 'invalid') {
                return 'issue';
            }

            return 'pending';
        }

        function getDisplayStatus(link) {
            if (link.manualStatus === 'normal') {
                return {
                    text: '已标正常',
                    className: 'status-ok'
                };
            }

            if (link.manualStatus === 'abnormal') {
                return {
                    text: '已标异常',
                    className: 'status-invalid'
                };
            }

            if (link.statusKey === 'ok') {
                return {
                    text: link.statusText || '正常',
                    className: 'status-ok'
                };
            }

            if (link.statusKey === 'restricted') {
                return {
                    text: link.statusText || '待确认',
                    className: 'status-restricted'
                };
            }

            if (link.statusKey === 'invalid') {
                return {
                    text: link.statusText || '疑似失效',
                    className: 'status-invalid'
                };
            }

            if (link.statusKey === 'checking') {
                return {
                    text: link.statusText || '检测中',
                    className: 'status-checking'
                };
            }

            return {
                text: link.statusText || '等待检测',
                className: ''
            };
        }

        function getManualStatusText(link) {
            if (link.manualStatus === 'normal') {
                return '人工标记：正常';
            }

            if (link.manualStatus === 'abnormal') {
                return '人工标记：异常';
            }

            return '';
        }

        function getPreviewStateText(link) {
            if (link.previewState === 'ready') {
                return '已保留最终预览帧';
            }

            if (link.previewState === 'unavailable') {
                return '未能留存预览';
            }

            if (link.previewState === 'checking') {
                return '正在生成中';
            }

            return '尚无留存预览';
        }

        function isLinkSelectable(link) {
            return getSummaryBucket(link) === 'issue';
        }

        function sleep(ms) {
            return new Promise(function(resolve) {
                window.setTimeout(resolve, ms);
            });
        }

        function normalizeUrl(value) {
            var source = String(value || '').trim();

            if (!source) {
                return '';
            }

            try {
                return normalizeHttpUrl(new URL(source));
            } catch (error) {
            }

            try {
                return normalizeHttpUrl(new URL('http://' + source));
            } catch (error) {
                return '';
            }
        }

        function normalizeHttpUrl(target) {
            if (!target || (target.protocol !== 'http:' && target.protocol !== 'https:')) {
                return '';
            }

            return target.href;
        }

        function appendCacheBuster(url) {
            try {
                var target = new URL(url);
                target.searchParams.set('_abnormal_links_probe', String(Date.now()));
                return target.href;
            } catch (error) {
                return url;
            }
        }

        function findClosestRole(node, role) {
            while (node && node !== tbodyEl) {
                if (node.getAttribute && node.getAttribute('data-role') === role) {
                    return node;
                }

                node = node.parentNode;
            }

            return null;
        }

        function escapeHtml(value) {
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }
    })();
</script>

<?php
include 'copyright.php';
include 'common-js.php';
include 'footer.php';
?>
