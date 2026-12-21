Version 8.0
-----------

Released: December 21th, 2026

Features:
* Modernize UI layout, shared styles, and responsive tables
* Add collapsible object browser tree with persistent state and pane resizing
* Improve SQL editor usability, syntax highlighting, and drag-and-drop upload
* Add SQL autocomplete (Ctrl+Space and dot) with alias support
* Add F9 query execution, auto-pagination toggle, and validation modal
* Adapt codebase and plugins for PHP 8.x and localize UI strings (including Russian UTF-8)

Bugs:
* Fix inline row editing errors under PHP 8.x ADOdb handling
* Fix double HTML entity escaping in language selector options
* Fix GuiControl toplinks hook typo and Report plugin URL/request/locale bugs

Incompatibilities:
* Require PHP 8.x or newer (PHP 7.x is no longer supported)
