(() => {
    const toggle = document.querySelector('[data-theme-toggle]')
    if (!toggle) return

    const label = toggle.querySelector('[data-theme-label]')

    const updateToggle = (theme) => {
        const isDark = theme === 'dark'
        toggle.setAttribute('aria-checked', String(isDark))
        toggle.setAttribute('title', isDark ? 'Turn off dark mode' : 'Turn on dark mode')
        if (label) label.textContent = isDark ? 'Light mode' : 'Dark mode'
    }

    const currentTheme = () => document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light'

    updateToggle(currentTheme())

    toggle.addEventListener('click', () => {
        const theme = currentTheme() === 'dark' ? 'light' : 'dark'
        document.documentElement.dataset.theme = theme
        updateToggle(theme)

        try {
            localStorage.setItem('forms-theme', theme)
        } catch (error) {
            // The selected theme still applies for the current page when storage is unavailable.
        }
    })
})()
