'use strict';

(function () {
    var storageKey = 'ims-theme';
    var root = document.documentElement;
    var savedTheme = null;

    try {
        savedTheme = window.localStorage.getItem(storageKey);
    } catch (error) {
        savedTheme = null;
    }

    var initialTheme = savedTheme === 'light' || savedTheme === 'dark'
        ? savedTheme
        : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches
            ? 'dark'
            : 'light');

    root.setAttribute('data-theme', initialTheme);

    document.addEventListener('DOMContentLoaded', function () {
        var buttons = Array.prototype.slice.call(
            document.querySelectorAll('[data-theme-toggle]')
        );

        function updateButtons(theme) {
            buttons.forEach(function (button) {
                var nextTheme = theme === 'dark' ? 'light' : 'dark';
                button.setAttribute('aria-label', 'Switch to ' + nextTheme + ' mode');
                button.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
                button.setAttribute('title', 'Switch to ' + nextTheme + ' mode');

                var label = button.querySelector('[data-theme-label]');
                if (label) {
                    label.textContent = theme === 'dark' ? 'Dark mode' : 'Light mode';
                }
            });
        }

        updateButtons(initialTheme);

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                var theme = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
                root.setAttribute('data-theme', theme);
                updateButtons(theme);

                try {
                    window.localStorage.setItem(storageKey, theme);
                } catch (error) {
                    // The current page still changes theme when storage is unavailable.
                }
            });
        });
    });
})();
