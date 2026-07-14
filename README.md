# AbnormalLinks for Typecho Handsome

仅适用于 Typecho 博客 **Handsome** 主题的友情链接巡检插件。它在管理员浏览器中逐条访问友链，辅助发现需要人工复核或处理的链接。

> [!IMPORTANT]
> 本插件不是通用 Typecho 友链插件，仅对 Handsome 主题及其常见友链数据结构提供兼容支持，其他主题不提供兼容保证。

## 功能

- 进入后台“友链巡检”页面时只读取友链列表，不自动发起检测。
- 手动开始、停止或重新检测，并显示检测进度、耗时和汇总结果。
- 可在插件设置页配置单条友链的默认超时时间，默认为 8 秒。
- 结合沙箱 iframe 预览与浏览器网络探测，标记正常、待确认、URL 异常或疑似失效。
- 在当前页面会话中回看最终预览帧，或在新窗口打开原站。
- 支持人工标记正常/异常、批量设为失效、单条设为失效和永久移除。
- 支持在插件设置页一键清空全部手动标记，避免旧标记长期覆盖新的自动检测结果。
- 检测过程不会自动修改友链；只有管理员确认执行处理操作后才会写入数据库。

## 环境要求

- Typecho 博客已启用并配置 Handsome 主题。
- 数据库中已存在 Handsome 友链功能使用的 `{表前缀}links` 表。
- 友链表至少包含 `lid`、`name`、`url` 字段，并包含 `state` 或 `sort` 状态字段之一。
- 使用最新版 Chrome、Edge、Firefox 或 Safari，并支持 Fetch、Promise、URL、URLSearchParams 和 async/await。Internet Explorer 不受支持。
- 使用人工标记功能时，PHP 进程需要对插件目录拥有写权限。

插件不会创建或迁移友链表。读取和失效处理规则如下：

- 表中存在 `state` 字段时，仅巡检 `state = 1` 的记录，“设为失效”会写入 `state = 0`。
- 不存在 `state` 字段时使用旧结构兼容模式，忽略 `sort = 'others'` 的记录，“设为失效”会写入 `sort = 'others'`。

## 安装

### 使用 Release 安装包

1. 从仓库的 [Releases](https://github.com/wang4386/AbnormalLinks-For-Ty-Handsome/releases) 下载 `AbnormalLinks.zip`。
2. 解压后确认目录名为 `AbnormalLinks`。
3. 将该目录上传到 Typecho 的 `usr/plugins/`，最终路径应为 `usr/plugins/AbnormalLinks/Plugin.php`。
4. 进入 Typecho 后台“控制台 -> 插件”，启用 `AbnormalLinks`。
5. 从后台菜单进入“友链巡检”。

### 使用 Git 安装

在 Typecho 的 `usr/plugins` 目录执行：

```bash
git clone https://github.com/wang4386/AbnormalLinks-For-Ty-Handsome.git AbnormalLinks
```

插件目录名必须严格保持为 `AbnormalLinks`。直接下载 GitHub 源码压缩包时，解压目录通常带有仓库名和分支名，必须重命名后再安装。

升级后若后台菜单名称没有刷新，请停用并重新启用一次插件。

## 使用

1. 打开“友链巡检”，等待列表拉取完成。
2. 点击“开始检测”，并在检测期间保持当前后台页面打开。
3. 对“待确认”或“疑似失效”的项目打开原站并人工复核。
4. 确认后再执行人工标记、设为失效或移除操作。

“停止”会在当前友链检测完成后结束本轮任务。检测完成或停止后，主按钮会变为“重新检测”。

巡检超时时间可在 Typecho 后台“控制台 -> 插件”中打开 `AbnormalLinks` 设置页修改，允许 1–60 秒。设置页的“清空手动标记记录”只清除人工覆盖，不会修改友链表，也不会自动开始新一轮检测；已打开的巡检页面需要刷新后才会显示清空后的结果。

## 数据与危险操作

- 人工标记保存在插件目录的 `manual_status.json` 中，该运行时文件不会提交到仓库。
- 删除或整体替换插件目录可能丢失人工标记，请在升级前备份该文件。
- “设为失效”会修改友链的 `state` 或 `sort` 字段。
- “移除”会从友链表永久删除对应记录。

执行批量失效或永久移除前，建议先备份数据库。

## 检测限制

检测发生在当前管理员浏览器中，不是服务器端 HTTP 状态检查。目标站会看到管理员当前网络的 IP、User-Agent 和访问时间。

受浏览器安全策略限制，插件无法可靠读取跨域响应的 HTTP 状态码。因此“正常”表示浏览器完成了启发式访问探测，不等同于服务端确认 HTTP 2xx；跨域 404/500 页面也可能被判断为可访问。处理异常结果前必须人工复核。

以下情况可能产生“待确认”、误判或无法预览：

- HTTPS 后台访问 HTTP 友链时触发混合内容拦截。
- CORS 和同源策略使浏览器无法读取跨域响应内容及状态码。
- 目标站设置的 `X-Frame-Options` 或 CSP `frame-ancestors` 阻止 iframe 预览。
- 目标站存在反爬、验证码、地区限制或加载超时。
- 浏览器扩展、代理、本机网络或隐私策略拦截请求。

预览是经过沙箱隔离的活动 iframe，仅在当前页面会话中保留，不是截图，也不是永久归档。

## 插件安装包结构

```text
AbnormalLinks/
├── Action.php
├── Check.php
├── Plugin.php
├── README.md
└── LICENSE
```

## 开源协议

本项目采用 [MIT License](LICENSE)。

作者：[倾城于你](https://qninq.cn/)
