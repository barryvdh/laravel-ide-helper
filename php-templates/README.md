The templates here are based on the official Laravel language server: https://github.com/laravel/lsp/tree/main/app/Lsp/Data/Templates
(before that they were part of the VS Code extension by Laravel: https://github.com/laravel/vs-code-extension)

Last synced with laravel/lsp commit 1bca8dd80a6662c511e0ddf8c9c17aa605edf811.

Modifications:
 - return instead of echo
 - do not serialize to JSON
 - do not use `LspHelper`
 - leave out the data that is only used by the editor (Livewire, Blade components, authenticatable)
 - auth: autoload the models instead of including every file, skip policies that can't be resolved, support any callable as ability
 - configs: keep the real type of the values, only add parent keys that exist, cache the parsed files
 - middleware: don't fail on a missing middleware class
 - translations: only collect the keys, include published translations of packages and registered JSON paths
 - views: only include Blade files
