<p align="center">
  <img src="https://raw.githubusercontent.com/mauriciodulce/craftcms-peak/main/public/visuals/statamic-peak-logo.svg" width="220" alt="Peak Logo" />
</p>

> 🚧 **Under construction.** This is an early draft of the Craft CMS port of Peak Tools.

> **Credits.** Peak Tools for Craft CMS is a port of [Statamic Peak Tools](https://github.com/studio1902/statamic-peak-tools). Peak, its design, templates, content model and documentation are the work of [Rob de Kort](https://github.com/robdekort) and [Studio 1902](https://1902.studio). This port brings that work to Craft CMS.

# Craft CMS Peak Tools

This is a plugin for [Peak for Craft CMS](https://github.com/mauriciodulce/craftcms-peak) that contains tools like the picture component, the noscript snippet, the pagination component, the skip links, the button attributes, the toolbar, the missing alt text widget and the browser appearance fields, snippets and listener.

[Read the docs](https://peak.1902.studio).

## How to Install

```bash
composer config repositories.craftcms-peak-tools vcs https://github.com/mauriciodulce/craftcms-peak-tools
composer require mauriciodulce/craftcms-peak-tools:dev-main
php artisan craft:plugin:install craftcms-peak-tools
```

You will have to manually add the `Exempt` field to your image volumes, the `Tracker event` field to your buttons and the widget to your dashboard.

## Contributing
Contributions and discussions are always welcome, no matter how large or small.

Read more about [how you can contribute](https://peak.1902.studio/other/contributing.html) here.

## License
Peak for Craft CMS is licensed under the GNU General Public License v3.0. Please see [License File](LICENSE) for more information. Craft CMS itself is commercial software and has its own license.
