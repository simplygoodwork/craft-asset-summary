<img src="resources/img/plugin-logo.png" width="100" height="100" alt="Asset Summary icon"></p>

# Asset Summary
## Plugin for Craft CMS 5.x

Utility to show total asset storage and large files. This is just based on filesizes stored in the database to give a guide and not a substitute for checking actual storage on your Asset hosting platform. If you're using native Craft CMS transforms, then your Asset storage will be higher.

## Requirements

This plugin requires Craft CMS 5.0 or later, and PHP 8.2 or later.

## Installation

### With DDEV
```bash
ddev composer require simplygoodwork/craft-asset-summary -w && ddev craft plugin/install asset-summary
```

### With Composer

Open your terminal and run the following commands:

```bash
# tell Composer to load the plugin
composer require simplygoodwork/craft-asset-summary

# tell Craft to install the plugin
./craft plugin/install asset-summary
```

### From the Plugin Store

Go to the Plugin Store in your project’s Control Panel and search for “Asset Summary”. Then press “Install”.


## Usage

Go to **Utilities > Asset Summary** in the Craft Control panel to see an overview of Asset Storage.

![Screenshot](resources/img/screenshot.png)


---

Brought to you by [Good Work](https://simplygoodwork.com).
