import { useCallback, useEffect, useState } from 'react'

export type Theme = 'light' | 'dark'

const THEME_STORAGE_KEY = 'theme'

function getInitialTheme(): Theme {
    if (typeof window === 'undefined') {
        return 'light'
    }

    const stored = window.localStorage.getItem(THEME_STORAGE_KEY)
    if (stored === 'dark' || stored === 'light') {
        return stored
    }

    return window.document.documentElement.classList.contains('dark') ? 'dark' : 'light'
}

function applyTheme(theme: Theme) {
    if (typeof window === 'undefined') {
        return
    }

    const root = window.document.documentElement
    root.classList.toggle('dark', theme === 'dark')
    root.style.colorScheme = theme
    window.localStorage.setItem(THEME_STORAGE_KEY, theme)
}

export function useTheme() {
    const [theme, setThemeState] = useState<Theme>(getInitialTheme)

    useEffect(() => {
        applyTheme(theme)
    }, [theme])

    const setTheme = useCallback((nextTheme: Theme) => {
        setThemeState(nextTheme)
    }, [])

    const toggleTheme = useCallback(() => {
        setThemeState((prev) => (prev === 'dark' ? 'light' : 'dark'))
    }, [])

    return {
        theme,
        isDark: theme === 'dark',
        setTheme,
        toggleTheme,
    }
}
