<?php
/** @var callable $h @var callable $url @var array $site @var string $app @var string $version */
$L = [
    'file' => '文件', 'size' => '大小', 'date' => '日期',
    'check' => '检查下载的文件：%1$s（Linux）、%2$s（macOS）或 %3$s（Windows PowerShell）必须显示相同的值。',
    'releases' => '所有版本', 'source' => '源代码',
    'none' => '此服务器上尚未发布任何下载。请联系管理员：',
];
?>
<h1>下载</h1>
<p class="pg-lead">将 <?= $h($app) ?> 安装到您自己的 Web 服务器上，供您的公司、客户或您自己使用。
  它是免费的开源软件（GPL 2.0 或更高版本）。当前版本：<b dir="ltr"><?= $h($version) ?></b>。</p>
<?php require N2F_ROOT . '/src/pages/_shared/download_files.php'; ?>

<h2>所需环境</h2>
<table class="pg-table">
  <tbody>
    <tr><th>Web 服务器</th><td>Apache 2.4（mod_php 或 PHP-FPM），或 nginx 搭配 PHP-FPM</td></tr>
    <tr><th>PHP</th><td>8.1 或更高版本，需要 ftp、curl、zip、mbstring、openssl 或 sodium 扩展（大多数默认已安装）</td></tr>
    <tr><th>数据库</th><td>MySQL 5.7+ 或 MariaDB 10.3+，用于日志（可选，但建议使用）</td></tr>
    <tr><th>磁盘</th><td>代码约 5 MB，另需空间存放临时文件和分享链接</td></tr>
  </tbody>
</table>
<p>缺少扩展不会导致安装失败：<?= $h($app) ?> 会准确告诉您缺少什么，其余功能照常工作。
  请参阅<a href="<?= $h($url('install')) ?>">安装说明</a>。</p>

<h2><span dir="ltr"><?= $h($version) ?></span> 版本的新功能</h2>
<ul>
  <li>按访问者和按 FTP 服务器设置每日数据量和服务器时间上限，让服务对所有人保持公平。</li>
  <li>自动检测批量上传（同一文件上传到多台服务器），并自动封禁。</li>
  <li>全新的管理面板：仪表盘、滥用举报调查、用量、封禁、错误和安全事件。</li>
  <li>管理员两步验证登录和失败锁定。</li>
  <li>自动删除旧的日志记录和残留文件。</li>
  <li>信息页面提供全部十一种语言版本。</li>
</ul>
