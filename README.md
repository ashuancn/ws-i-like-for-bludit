# WS I Like

A like button for [Bludit CMS](https://www.bludit.com/). Adds a thumbs-up control next to the category and tag row on article pages — one click increments a counter, no login, no page reload, no database.

[中文说明](#中文说明) · [Install](#installation) · [Configuration](#configuration) · [How it works](#how-it-works)

| | |
|---|---|
| **Compatible** | Bludit 3.14 / 3.16 |
| **Version** | 1.1.1 |
| **PHP** | 7.4+ |
| **License** | MIT |
| **Dependencies** | none — no icon font, no CSS framework, no database |

---

## Features

| Feature | Description |
|---|---|
| Article-only button | Renders only on article detail pages, never on the home or listing pages |
| Asynchronous counter | Posts to a standalone `ajax.php` over XHR; the page never reloads |
| Optimistic update | The button turns accent-coloured and the number increments immediately, then reconciles with the server response |
| Duplicate guard | `localStorage` remembers the like per article key, per browser |
| Flat-file storage | Counts live in one JSON file under `bl-content/workspaces/`; no database required |
| Admin settings | Enable/disable, button label, show or hide the count, hide after liked |
| Zero icon dependency | The thumbs-up is an inline SVG, so a missing or mismatched icon font cannot break it |

## Screenshots

### On an article page

![Like button on an article page](screenshot-front.png)

### Admin settings

![Plugin settings page](screenshot-settings.jpg)

---

## Requirements

- **Bludit 3.x** — tested on 3.14 and 3.16
- **PHP 7.4 or newer**
- A theme that calls the `pageMetaBottom` hook (see [Theme integration](#theme-integration))
- Write permission on `bl-content/workspaces/`

No icon font, CSS framework, or JavaScript library is needed.

---

## Installation

### 1. Download

```bash
# latest release
curl -L -o ws-i-like.zip \
  https://github.com/ashuancn/ws-i-like-for-bludit/archive/refs/tags/v1.1.1.zip
```

Or clone the repository and use the folder directly.

### 2. Place the plugin

Unzip and copy the whole `ws-i-like` folder into your plugin directory:

```
<BLUDIT_ROOT>/bl-plugins/ws-i-like/
```

> **The folder name must stay `ws-i-like`.** `ajax.php` hardcodes the data path from this directory name. Renaming it leaves the plugin able to *read* counts but unable to *write* them — the number renders, but clicking never increments it.

### 3. Activate

Admin → **Plugins** → find **WS I Like** → **Activate**.

Activation redirects straight to the settings page. Choose **Cancel** to return to the plugin list; the settings stay reachable from the **Settings** link at any time.

### 4. Make sure the data directory is writable

Bludit creates `bl-content/workspaces/ws-i-like/` during activation. On a hardened server, create it yourself:

```bash
# Linux
mkdir -p bl-content/workspaces/ws-i-like
chmod 775 bl-content/workspaces/ws-i-like
```

On Windows, grant **Modify** to the account Apache or IIS runs under.

### 5. Theme integration

The plugin renders through a **custom hook** named `pageMetaBottom`. A theme that never calls it shows no button at all.

Add the call inside the container that holds the category and tag row:

```php
<div class="meta-bottom">
    <!-- categories, tags … -->
    <?php Theme::plugins('pageMetaBottom'); ?>
</div>
```

Verified with the `dooo`, `nimbuswu`, and `editorialwu` themes. On any other theme, place the call wherever the meta row is rendered.

> If the button does not appear, this is the first thing to check — see [Troubleshooting](#troubleshooting).

---

## Usage

An article page then shows:

```
👍 Like  3
```

Clicking it:

- switches the icon from outline to solid and colours the button with the theme accent
- increments the number instantly (optimistic update)
- replaces the number with the server value once the request returns

Clicking again does nothing — `localStorage` has already recorded the like for that article. If **Hide after liked** is enabled, the button disappears instead of staying highlighted.

---

## Configuration

Admin → **Plugins** → **WS I Like** → **Settings**.

| Option | Default | Effect |
|---|---|---|
| Enable like button | On | Hides the button site-wide; **existing counts are kept** |
| Button label | `点赞` | Text after the icon. Leave empty to show the icon only |
| Show count | On | When off, the button renders without the number |
| Hide after liked | Off | The button disappears once the reader has liked, instead of staying highlighted |

Implementation note: Bludit's `Plugin::post()` only saves fields present in `$_POST`, and a browser does not submit an unchecked checkbox at all. Every checkbox therefore carries a hidden `<input type="hidden" value="false">` companion; without it, an option could be switched on but never off.

Editing `db.php` directly also works, but the next admin save overwrites it.

---

## How it works

### Hook registration

`init()` attaches the plugin to the custom hook:

```php
$plugins['pageMetaBottom'][] = $this;
```

Bludit's `buildPlugins()` auto-registers *standard* events for installed plugins, but custom hooks must be pushed by the plugin itself. Registration happens during construction, before the theme renders, so the hook is populated in time.

### Rendering — `pageMetaBottom()`

Guards: `enabled` is truthy, `$url->whereAmI() === 'page'`, and `$page` exists.

Output:

```html
<span class="ws-i-like" data-page="article-key" data-hide-liked="0">
  <span class="ws-i-like-btn">
    <svg class="ws-i-like-icon">…</svg>
    <span class="ws-i-like-label">Like</span>
  </span>
  <span class="ws-i-like-count">3</span>
</span>
```

The label node is omitted when the setting is empty. The count node is omitted entirely when **Show count** is off; the front-end script already tolerates its absence.

### Asset injection — `siteBodyEnd()`

On article pages only, inline `<style>` and `<script>` are emitted:

1. For each `.ws-i-like`, read the `localStorage` flag for its article key and apply the liked state.
2. On click: bail out if already liked, otherwise update the DOM optimistically, write `localStorage`, and XHR POST.

### Server — `ajax.php`

A standalone script that does **not** bootstrap Bludit, therefore has no session and no CSRF token.

| Step | Behaviour |
|---|---|
| Method check | Non-POST → `405` |
| Parse | Reads the JSON body from `php://input`, takes `page_key` |
| Validate | Empty, or containing `..`, `/`, or `\` → `400` |
| Load | Reads `likes.json`; invalid JSON is treated as an empty map |
| Increment | `+1` if present, otherwise set to `1` |
| Write | `file_put_contents(..., LOCK_EX)` |
| Respond | `{"success":true,"likes":N}`; write failure → `500` |

---

## Data and storage

Runtime files — back up these two and nothing else:

```
bl-content/databases/plugins/ws-i-like/db.php   # settings
bl-content/workspaces/ws-i-like/likes.json      # counts
```

`likes.json` maps a Bludit page key to its accumulated count:

```json
{
  "an-article-page-key": 2,
  "another-article": 1
}
```

`db.php` fields:

| Field | Type | Default | Meaning |
|---|---|---|---|
| `enabled` | bool | `true` | Master switch |
| `label` | string | `点赞` | Button text; empty means icon only |
| `showCount` | bool | `true` | Render the number |
| `hideWhenLiked` | bool | `false` | Hide the button after a like |
| `position` | string | `"1"` | Bludit internal |

An older `db.php` missing the newer keys still works: `getValue()` falls back to the declared defaults, so no migration step is needed.

### Migrating to another site

Copy the plugin folder plus the two files above to the same relative paths, then activate the plugin once. Activation does not overwrite an existing `likes.json`.

---

## Troubleshooting

### The button does not appear

Check in this order:

1. You are on an **article detail page** — the button is intentionally absent from the home, category, and tag listings.
2. **The theme calls `Theme::plugins('pageMetaBottom')`.** This is the most common cause by far.
3. `enabled` is `false` in `db.php`.
4. The plugin is actually active — `db.php` exists and the plugin is not deactivated.

### The count goes up but resets after a reload

The write failed. Check:

- `bl-content/workspaces/ws-i-like/` is writable by the web process
- `ajax.php` returns `200` in the browser network tab. A `404` usually means Bludit lives in a subdirectory and the plugin URL is being rewritten, or the site was installed under a path the plugin does not expect

### Unchecking an option in the admin does not stick

Fixed in 1.1. If you maintain a fork, confirm every checkbox has its hidden `false` companion — otherwise the unchecked state is never submitted.

### The icon renders as an empty box

Pre-1.1.1 builds looked up a glyph in Bootstrap Icons by codepoint. Re-upload the current `plugin.php`; the icon is now an inline SVG and has no font dependency at all.

### "Incompatible" in the plugin list

`metadata.json` declares `"compatible": "3.14,3.16"`. Bludit compares only major.minor, so a 3.15 install reports incompatible. Add the version to the list, for example `"3.14,3.15,3.16"`.

### Colours clash with the theme

The plugin prefers the `--dooo-*` custom properties and falls back to `#8E8879` / `#F06445`. Define them in the theme to match its palette:

```css
--dooo-text-secondary: rgba(var(--default-color-rgb), 0.6);
--dooo-border:        rgba(var(--default-color-rgb), 0.15);
--dooo-card:          var(--background-color, #fff);
--dooo-accent:        var(--accent-color);
```

---

## Known limitations

1. **The duplicate guard is client-side only.** Clearing storage, switching browsers, or calling the endpoint directly allows another like.
2. **No rate limiting.** `ajax.php` has no per-IP throttle, so a script can inflate a counter. On a public site, rate-limit the path at the reverse proxy.
3. **No CSRF token.** The endpoint is session-free by design; the blast radius is a single counter increment.
4. **Read-modify-write is not atomic.** `LOCK_EX` prevents interleaved writes, but two simultaneous requests can still lose one increment.
5. **The directory name is hardcoded.** `ajax.php` builds its data path from `ws-i-like`; renaming the folder breaks writes.

---

## Uninstalling

Admin → **Plugins** → **WS I Like** → **Deactivate**.

> **Deactivation is destructive.** Bludit's "Deactivate" calls `uninstall()`, which recursively deletes both:
>
> - `bl-content/databases/plugins/ws-i-like/`
> - `bl-content/workspaces/ws-i-like/` — **including `likes.json`**
>
> Copy `likes.json` out first if the counts matter.

---

## Changelog

### 1.1.1
- Icon is now an inline SVG; the thumbs-up no longer depends on an icon font
- Fixes the filled state rendering as a blank box (the old codepoint `0xf5ca` actually resolved to `textarea-resize`)
- Outline and solid are two SVG paths toggled in CSS; colour inherits from `currentColor`

### 1.1
- Adds the admin settings page: master switch, label, show count, hide after liked
- `compatible` widened to `3.14,3.16`, removing the false incompatibility notice on 3.16
- Checkboxes gained a hidden `false` companion, fixing "cannot uncheck"

### 1.0
- First release

---

## License

MIT — see [LICENSE](LICENSE).

---

# 中文说明

Bludit 文章点赞插件。在文章页底部的「分类 / 标签」行追加一个点赞按钮，读者点一下即可为当前文章 +1，计数持久化到 JSON 文件，不需要数据库、不需要登录、页面不刷新。

| 项目 | 说明 |
|---|---|
| 兼容版本 | Bludit 3.14 / 3.16 |
| 当前版本 | 1.1.1 |
| PHP | 7.4+ |
| 许可 | MIT |

## 功能特性

| 特性 | 说明 |
|---|---|
| 仅文章页 | 只在文章详情页显示，首页和列表页不出现 |
| 异步计数 | 通过 XHR 提交到独立的 `ajax.php`，页面不刷新 |
| 乐观更新 | 点击瞬间按钮变色、数字 +1，服务端返回后校正 |
| 防重复 | `localStorage` 按文章 Key 记忆，同一浏览器同一篇只记一次 |
| 文件存储 | 计数存在一个 JSON 文件里，无需数据库 |
| 后台开关 | 可开关按钮、改文字、控制计数显示、设置已赞后隐藏 |
| 零图标依赖 | 大拇指是内联 SVG，图标字体缺失或版本不符都不影响 |

## 安装

1. 把 `ws-i-like` 整个文件夹放到 `<Bludit根目录>/bl-plugins/ws-i-like/`

   > 目录名必须保持 `ws-i-like`。`ajax.php` 的数据路径按这个目录名硬编码，改名会导致「能读不能写」——数字能显示，但点了不增加。

2. 后台 → **插件** → **WS I Like** → **激活**

3. 确认 `bl-content/workspaces/ws-i-like/` 可写。权限较严时手动创建：

   ```bash
   mkdir -p bl-content/workspaces/ws-i-like
   chmod 775 bl-content/workspaces/ws-i-like
   ```

4. **主题适配（必做）**：插件通过自定义钩子 `pageMetaBottom` 输出按钮，主题必须调用它，否则按钮完全不显示。在分类/标签那一行的容器内加入：

   ```php
   <?php Theme::plugins('pageMetaBottom'); ?>
   ```

   已验证支持 `dooo`、`nimbuswu`、`editorialwu` 三个主题。

## 后台设置

后台 → **插件** → **WS I Like** → **设置**：

| 选项 | 默认 | 说明 |
|---|---|---|
| 启用点赞按钮 | 开 | 关闭后不再输出按钮，**已有计数保留** |
| 按钮文字 | `点赞` | 留空则只显示图标 |
| 显示点赞数 | 开 | 关闭后不显示数字 |
| 已点赞后隐藏按钮 | 关 | 开启后点过赞按钮消失，默认保持高亮 |

> 实现细节：Bludit 的 `Plugin::post()` 只保存 `$_POST` 里存在的字段，而复选框未勾选时浏览器不提交该字段。所以每个 checkbox 前都有 `<input type="hidden" value="false">` 兜底，否则取消勾选无法保存。

## 数据文件

```
bl-content/databases/plugins/ws-i-like/db.php   # 插件配置
bl-content/workspaces/ws-i-like/likes.json      # 点赞计数
```

迁移到新站：复制插件目录 + 上面两个文件到相同相对路径，再激活一次即可（激活不会覆盖已有的 `likes.json`）。

## 常见问题

**按钮不显示**
1. 当前不是文章详情页（首页/分类/标签页本来就不显示）
2. 主题没调用 `Theme::plugins('pageMetaBottom')` —— 最常见原因
3. `db.php` 里 `enabled` 为 `false`
4. 插件未激活

**点击后数字变了，刷新又掉回去**
写入失败。检查 `bl-content/workspaces/ws-i-like/` 是否有写权限，以及 `ajax.php` 是否返回 200。

**图标显示成方块**
1.1.1 已改为内联 SVG，不会再有方块。若仍出现，说明站点上是旧版 `plugin.php`，重新上传覆盖。

**后台显示「不兼容」**
`metadata.json` 声明的是 `3.14,3.16`。若你是 3.15，补一项即可，如 `3.14,3.15,3.16`。

## 已知限制

1. **防重复仅在前端** —— 换浏览器、清缓存、直接调接口都能再刷
2. **无速率限制** —— 建议在 Nginx/Apache 层对该路径限速
3. **无 CSRF 校验** —— 不依赖会话，影响面仅限单篇计数 +1
4. **读-改-写非原子** —— 极高并发下可能丢计数
5. **目录名硬编码** —— 重命名插件目录会导致写入失败

## 卸载

后台 → **插件** → **WS I Like** → **停用**。

> ⚠️ 停用会调用 `uninstall()`，**递归删除**配置目录和 `workspaces/ws-i-like/`（含 `likes.json`）。想保留数据请先复制出来。

## 许可

MIT
