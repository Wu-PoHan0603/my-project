# 暖途 CareRoute

## 本機配送作業

在 XAMPP 專案目錄執行 `php spark migrate` 後，管理員或調度人員可從首頁開啟「配送任務與即時定位」。先在案主詳細頁確認到訪錨點，再於配送任務頁發布餐線版本並指派已啟用且綁定帳號的送餐員。配送員須在安全來源開啟任務頁，開始配送並允許定位。操作中的網頁須保持開啟。

## 地址定位與測試案主

開發環境執行 `php spark clients:seed-district-routes` 可將測試資料補齊為 100 位，按臺北市 12 個行政區分為 A–L 餐線，並按座標距離產生站序。公開門牌與座標源自[交通部觀光署](https://data.gov.tw/dataset/7777)及[內政部國土測繪中心](https://data.gov.tw/dataset/139251)。指令可重跑，會保留已建立的測試姓名。即時地圖會顯示有座標的案主站點，並獨立顯示配送中的位置與路線。

這組公開場館地址可在本機直接帶入經緯度。其他地址可在 `.env` 指定組織核准、含臺灣門牌資料的 Nominatim 相容服務，例如 `careRoute.geocodingBaseUrl = "http://127.0.0.1:8081"`。服務會接收輸入的地址。查無唯一門牌結果時可在案主詳細資料手動補填。

## 道路規劃服務

在部署環境的 `.env` 指定可使用的 OSRM 服務。服務須載入配送地區的道路資料，並支援設定的交通模式。請使用組織核准的端點，因為規劃會傳送起點、停靠點及選填終點的精確經緯度。

```ini
careRoute.routingBaseUrl = "http://127.0.0.1:5000"
careRoute.routingProfile = "driving"
```

未設定端點時，地圖顯示依站序直線連接。設定端點後，新發布版本會保存道路形狀、估計里程及行車時間。服務無法規劃時，發布表單保留輸入供修正。既有版本可繼續使用，若要採用道路規劃，請重新發布餐線，再以新版本指派任務。

## CodeIgniter 4 Application Starter

## What is CodeIgniter?

CodeIgniter is a PHP full-stack web framework that is light, fast, flexible and secure.
More information can be found at the [official site](https://codeigniter.com).

This repository holds a composer-installable app starter.
It has been built from the
[development repository](https://github.com/codeigniter4/CodeIgniter4).

More information about the plans for version 4 can be found in [CodeIgniter 4](https://forum.codeigniter.com/forumdisplay.php?fid=28) on the forums.

You can read the [user guide](https://codeigniter.com/user_guide/)
corresponding to the latest version of the framework.

## Installation & updates

`composer create-project codeigniter4/appstarter` then `composer update` whenever
there is a new release of the framework.

When updating, check the release notes to see if there are any changes you might need to apply
to your `app` folder. The affected files can be copied or merged from
`vendor/codeigniter4/framework/app`.

## Setup

Copy `env` to `.env` and tailor for your app, specifically the baseURL
and any database settings.

## Important Change with index.php

`index.php` is no longer in the root of the project! It has been moved inside the *public* folder,
for better security and separation of components.

This means that you should configure your web server to "point" to your project's *public* folder, and
not to the project root. A better practice would be to configure a virtual host to point there. A poor practice would be to point your web server to the project root and expect to enter *public/...*, as the rest of your logic and the
framework are exposed.

**Please** read the user guide for a better explanation of how CI4 works!

## Repository Management

We use GitHub issues, in our main repository, to track **BUGS** and to track approved **DEVELOPMENT** work packages.
We use our [forum](http://forum.codeigniter.com) to provide SUPPORT and to discuss
FEATURE REQUESTS.

This repository is a "distribution" one, built by our release preparation script.
Problems with it can be raised on our forum, or as issues in the main repository.

## Server Requirements

PHP version 8.2 or higher is required, with the following extensions installed:

- [intl](http://php.net/manual/en/intl.requirements.php)
- [mbstring](http://php.net/manual/en/mbstring.installation.php)

> [!WARNING]
> - The end of life date for PHP 7.4 was November 28, 2022.
> - The end of life date for PHP 8.0 was November 26, 2023.
> - The end of life date for PHP 8.1 was December 31, 2025.
> - If you are still using below PHP 8.2, you should upgrade immediately.
> - The end of life date for PHP 8.2 will be December 31, 2026.

Additionally, make sure that the following extensions are enabled in your PHP:

- json (enabled by default - don't turn it off)
- [mysqlnd](http://php.net/manual/en/mysqlnd.install.php) if you plan to use MySQL
- [libcurl](http://php.net/manual/en/curl.requirements.php) if you plan to use the HTTP\CURLRequest library
