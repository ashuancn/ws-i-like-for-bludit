# WS I Like — Bludit 文章点赞插件

在文章页底部的「分类 / 标签」行追加一个 👍 点赞按钮，读者点一下即可为当前文章 +1，计数持久化到 JSON 文件。

## 1. 功能特性

| 特性 | 说明 |
| --- | --- |
| 文章页点赞 | 仅在文章详情页（`$url->whereAmI() === 'page'`）显示按钮 |
| 异步计数 | 点击后通过 `fetch/XHR` POST 到 `ajax.php`，无需刷新页面 |
| 乐观更新 | 点击瞬间按钮变红、计数 +1，服务端返回后再校正 |
| 防重复点击 | 用 `localStorage` 按文章 Key 记忆，同一浏览器同一篇只记一次 |
| 轻量存储 | 计数存在 `bl-content/workspaces/ws-i-like/likes.json`，无需数据库 |
| 后台可视化开关 | 插件设置页可开关按钮、改按钮文字、控制计数显示、设置已赞后隐藏 |
| 图标零依赖 | 大拇指用内联 SVG 绘制，不依赖任何图标字体 |

---

## 界面预览

### 文章页效果

![文章页点赞按钮](screenshot-front.png)

### 后台设置

![后台设置](screenshot-settings.jpg)

## 2. 环境要求

- **Bludit 3.x**（3.14 / 3.16 已验证）
- **PHP 7.4+**
- **无需任何图标字体或 CSS 框架**

## 3. 文件结构

```
bl-plugins/ws-i-like/
├── metadata.json          # 插件元信息（名称、版本、兼容版本、说明）
├── plugin.php             # 主类 pluginWSILike，钩子 + 前端 CSS/JS
├── ajax.php               # 独立 AJAX 接口，负责 +1 并写盘
├── languages/
│   └── en.json            # 后台显示名与描述（当前只有英文）
├── screenshot-settings.jpg # 后台设置页截图
└── README.md              # 本文件
```

运行期生成的数据：

```
bl-content/databases/plugins/ws-i-like/db.php   # 插件配置
bl-content/workspaces/ws-i-like/likes.json      # 点赞计数
```

`db.php` 字段：

| 字段 | 类型 | 默认 | 说明 |
| --- | --- | --- | --- |
| `enabled` | bool | `true` | 总开关 |
| `label` | string | `点赞` | 按钮文字，留空则只显示图标 |
| `showCount` | bool | `true` | 是否显示点赞数 |
| `hideWhenLiked` | bool | `false` | 已点赞后是否隐藏按钮 |
| `position` | string | `"1"` | Bludit 内部字段 |

`likes.json` 结构：

```json
{
    "文章-page-key-1": 2,
    "文章-page-key-2": 1
}
```

键是 Bludit 的 page key（由标题/别名生成），值是累计点赞数。

## 4. 安装

### 4.1 上传

把整个 `ws-i-like` 文件夹放到：

```
<Bludit根目录>/bl-plugins/ws-i-like/
```

目录名必须是 `ws-i-like`。`ajax.php` 里的数据路径是按这个目录名硬编码的：

```php
$dataFile = dirname(__DIR__, 2) . '/bl-content/workspaces/ws-i-like/likes.json';
```

改名会导致**能读不能写**（读取侧走 `$this->workspace()` 是动态的，写入侧是写死的）。

### 4.2 激活

后台 → **插件** → 找到 **WS I Like** → 点 **激活**。

激活后会自动跳转到插件设置页，可在这里配置开关（见第 5 节）。若想稍后再配，点「取消」回到插件列表即可，设置随时可从列表里的「设置」进入。

### 4.3 确认数据目录

激活时 Bludit 会自动 `mkdir` 出 `bl-content/workspaces/ws-i-like/`。
如果服务器权限较严，手动建目录并给写权限：

```bash
# Linux
mkdir -p bl-content/workspaces/ws-i-like
chmod 775 bl-content/workspaces/ws-i-like

# Windows(IIS/Apache) —— 给 IIS_IUSRS / Apache 运行账户「修改」权限
```

### 4.4 主题适配

插件通过**自定义钩子** `pageMetaBottom` 输出按钮，主题必须在文章页模板里调用它，否则按钮**完全不显示**。

调用写法（放在分类/标签那一行的容器内）：

```php
    <?php Theme::plugins('pageMetaBottom'); ?>
```

换用其它主题时，请自行在文章模板的合适位置补上这一行。

## 5. 使用

1. 打开任意**文章页**，会看到：

   ```
   👍 点赞  3
   ```

2. 点击按钮：
   - 按钮变主题强调色（默认 `#F06445`），图标切换为实心大拇指
   - 数字立即 +1（乐观更新）
   - 后台 POST 成功后，用服务端返回的真实值覆盖数字

3. 再次点击无效（`localStorage` 已记录），按钮保持高亮状态。
   若后台开启了「已点赞后隐藏按钮」，点过后按钮直接消失。

### 后台设置

后台 → **插件** → **WS I Like** → **设置**，包含四项：

| 选项 | 默认 | 说明 |
| --- | --- | --- |
| 启用点赞按钮 | 开 | 关闭后文章页不再输出按钮，**已有计数保留** |
| 按钮文字 | `点赞` | 显示在图标后，留空则只显示图标 |
| 显示点赞数 | 开 | 关闭后只显示按钮，不显示数字 |
| 已点赞后隐藏按钮 | 关 | 开启后读者点过赞，按钮从页面消失；默认是保持高亮可见 |

> 实现细节：Bludit 的 `Plugin::post()` 只保存 `$_POST` 里存在的字段，而浏览器在复选框未勾选时**不会提交该字段**。
> 所以每个 checkbox 前面都放了一个 `<input type="hidden" value="false">` 兜底，否则一旦取消勾选就再也关不掉。
>
> 直接改 `db.php` 也能生效（字段见第 3 节表格），但优先级低于后台保存。

## 6. 工作原理

### 6.1 钩子注册

`init()` 里把自身挂到自定义钩子 `pageMetaBottom`：

```php
$plugins['pageMetaBottom'][] = $this;
```

Bludit 内核的 `buildPlugins()` 只把**已安装**插件的标准事件自动压入 `$plugins[$event]`，
自定义钩子需要在 `init()` 里手动注册——本插件在构造阶段就完成注册，早于主题渲染，因此生效。

### 6.2 渲染（`pageMetaBottom`）

- 校验：`enabled` 为真、`$url->whereAmI() === 'page'`、`$page` 存在
- 输出：`<span class="ws-i-like" data-page="<pageKey>" data-hide-liked="0|1">` + 按钮 + 计数
- 按钮文字取 `label`，为空则省略文字节点
- 计数受 `showCount` 控制，关闭时**不渲染** `.ws-i-like-count` 节点（前端 JS 已做空值判断）
- 计数来自 `getLikeCount()`，读 `likes.json`，不存在则返回 `0`

### 6.3 资源注入（`siteBodyEnd`）

仅在文章页输出内联 `<style>` + `<script>`：

- 样式：圆角胶囊按钮、hover 高亮、`@keyframes` 弹跳动画
- 逻辑：
  1. 遍历 `.ws-i-like`，按 `data-page` 取 `localStorage` 标记，已赞则加 `ws-liked`
  2. 点击 → 若已赞则 return；否则乐观更新 + 写 `localStorage` + `XHR POST`

### 6.4 服务端（`ajax.php`）

独立的裸 PHP 脚本，**不加载 Bludit 内核**（因此无会话、无 CSRF）：

| 步骤 | 行为 |
| --- | --- |
| 方法校验 | 非 POST → `405` |
| 参数解析 | 读 `php://input` 的 JSON，取 `page_key` |
| 安全校验 | 空值 / 含 `..` / 含 `/` / 含 `\` → `400` |
| 读取 | 读 `likes.json`，非法 JSON 视为空数组 |
| 递增 | 存在则 +1，不存在则置 1 |
| 写入 | `file_put_contents(..., LOCK_EX)` |
| 返回 | `{"success":true,"likes":N}`；写失败 → `500` |


## 7. 备份与迁移

只需要备份两个文件：

```
bl-content/workspaces/ws-i-like/likes.json
bl-content/databases/plugins/ws-i-like/db.php
```

迁移到新站：把插件目录 + 上面两个文件按原路径复制过去，再在后台激活一次即可（激活不会覆盖已有的 `likes.json`）。

