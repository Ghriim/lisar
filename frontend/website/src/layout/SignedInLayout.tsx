import { BookOpen, Calculator, CalendarDays, ChartColumn, Dumbbell, House, ListChecks, Mail, Settings, Sprout, Trophy, Users } from 'lucide-react'
import { useState, useSyncExternalStore } from 'react'
import { Outlet } from 'react-router-dom'
import { useAuth } from '../auth/useAuth'
import { useExperienceSync } from '../features/status/queries'
import { type NavItem, PageShell, SideNav, SystemNotices } from '../components'

const PRIMARY: NavItem[] = [
    { to: '/', label: 'Tableau de bord', icon: House },
    { to: '/todos', label: 'TODOs', icon: ListChecks },
    { to: '/planning', label: 'Planning', icon: CalendarDays },
    { to: '/habitudes', label: 'Habitudes', icon: Sprout },
    { to: '/workouts', label: 'Entraînements', icon: Dumbbell, alsoUnder: ['/routines'] },
    { to: '/records', label: 'Records', icon: Trophy },
    { to: '/bibliotheque', label: 'Bibliothèque', icon: BookOpen },
    { to: '/calcul-mental', label: 'Calcul mental', icon: Calculator },
    { to: '/statistiques', label: 'Statistiques', icon: ChartColumn },
]

const SECONDARY: NavItem[] = [
    { to: '/messages', label: 'Messages', icon: Mail },
    { to: '/amis', label: 'Amis', icon: Users },
    { to: '/reglages', label: 'Réglages', icon: Settings },
]

/** Below this, the menu is icons only whatever was chosen: the screen needs the width more. */
const NARROW = '(max-width: 720px)'

const STORAGE_KEY = 'lisar.sideNav.collapsed'

/** Every signed-in route renders inside this: the menu, then the page the URL names. */
export function SignedInLayout() {
    const { signOut } = useAuth()
    const { notices, close } = useExperienceSync()
    const narrow = useMediaQuery(NARROW)
    const [collapsed, setCollapsed] = useState(readCollapsed)

    const toggle = () => {
        setCollapsed(!collapsed)
        writeCollapsed(!collapsed)
    }

    return (
        <PageShell
            nav={
                <SideNav
                    primary={PRIMARY}
                    secondary={SECONDARY}
                    collapsed={narrow || collapsed}
                    onToggle={narrow ? undefined : toggle}
                    onSignOut={() => void signOut()}
                />
            }
        >
            <Outlet />
            <SystemNotices notices={notices} onClose={close} />
        </PageShell>
    )
}

function useMediaQuery(query: string): boolean {
    return useSyncExternalStore(
        (onChange) => {
            const list = window.matchMedia(query)
            list.addEventListener('change', onChange)
            return () => list.removeEventListener('change', onChange)
        },
        () => window.matchMedia(query).matches,
    )
}

// A preference of this browser, nothing more: storage can be missing or refuse, and the menu
// then simply opens unfolded.
function readCollapsed(): boolean {
    try {
        return window.localStorage.getItem(STORAGE_KEY) === '1'
    } catch {
        return false
    }
}

function writeCollapsed(collapsed: boolean): void {
    try {
        window.localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0')
    } catch {
        // Not remembered, and that is all.
    }
}
