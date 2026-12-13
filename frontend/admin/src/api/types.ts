/** The API contract, transcribed. Every shape here mirrors a DataOutput on the back end. */

export const ROLE_ADMIN = 'ROLE_ADMIN'

export interface User {
    id: number
    username: string
    email: string
    avatar: string | null
    isActive: boolean
    role: string
    lastSignedInAt: string | null
    createdAt: string | null
    updatedAt: string | null
}

export interface Session {
    accessToken: string
    expiresIn: number
    tokenType: string
}

/** The envelope every paginated list answers with. */
export interface Page<TItem> {
    items: TItem[]
    total: number
    page: number
    perPage: number
}

export interface UserComment {
    id: number
    body: string
    authorId: number
    authorUsername: string
    createdAt: string | null
}

export interface Category {
    id: number
    label: string
    isPersonal: boolean
    /** Set on every common category: the icon of everything filed in it. */
    icon: string | null
    /** The stat what is done in the category feeds: one of STATS. */
    stat: string
}

export interface CategoryPayload {
    label: string
    icon: string
    stat: string
}

/** The icons a common category wears, mirroring CategoryIconRegistry. Kept in sync by hand. */
export const CATEGORY_ICONS = [
    'home',
    'run',
    'book',
    'dumbbell',
    'droplet',
    'leaf',
    'moon',
    'heart',
    'target',
    'guitar',
    'brush',
    'notebook',
    'monitor',
] as const

/** The habit-catalogue vocabularies, mirroring the backend registries. Kept in sync by hand. */
export const HABIT_SOURCES = ['manual', 'tracker'] as const
export const HABIT_TRACKERS = ['steps', 'hydration', 'workout'] as const

export interface Habit {
    id: number
    name: string
    sourceKind: string
    trackerKind: string | null
    trackerThreshold: number | null
    /** Always a common category, or none. */
    category: Category | null
    isActive: boolean
}

export interface HabitPayload {
    name: string
    sourceKind: string
    trackerKind: string | null
    trackerThreshold: number | null
    categoryId: number | null
}

export interface Equipment {
    id: number
    name: string
    hasWeight: boolean
    hasDistance: boolean
    isActive: boolean
}

export interface EquipmentPayload {
    name: string
    hasWeight: boolean
    hasDistance: boolean
}

/** The set-type palette, mirroring the backend's SetTypeColourRegistry. Kept in sync by hand. */
export const SET_TYPE_COLOURS = ['red', 'orange', 'yellow', 'green', 'teal', 'blue', 'purple', 'pink', 'grey'] as const

export interface SetType {
    id: number
    name: string
    colour: string
    isActive: boolean
    /** The one a set takes when it is logged without one. Exactly one type carries it. */
    isDefaultType: boolean
}

export interface SetTypePayload {
    name: string
    colour: string
    isDefaultType: boolean
}

export interface MuscleGroup {
    id: number
    name: string
    isActive: boolean
}

export interface Muscle {
    id: number
    name: string
    isActive: boolean
    muscleGroupId: number
    muscleGroupName: string
    /** A muscle is offered to new movements only when its group is active too. */
    muscleGroupIsActive: boolean
}

export interface MusclePayload {
    name: string
    muscleGroupId: number
}

export interface MovementFamily {
    id: number
    name: string
    isActive: boolean
}

/**
 * A common movement. Its family, muscles and equipments each carry their own status: a movement
 * keeps what was retired after it took it on, and the list has to be able to say so.
 */
export interface Movement {
    id: number
    name: string
    description: string | null
    videoUrl: string | null
    movementFamilyId: number
    movementFamilyName: string
    movementFamilyIsActive: boolean
    primaryMuscle: Muscle
    /** By name. */
    secondaryMuscles: Muscle[]
    /** By name; empty for a bodyweight movement. */
    equipments: Equipment[]
    tracksReps: boolean
    tracksWeight: boolean
    tracksDuration: boolean
    tracksDistance: boolean
    isUnilateral: boolean
    /** strength, endurance or agility: the physical stat the experience it earns goes to. */
    primaryStat: string
    /** None, one or two, never the primary one. */
    secondaryStats: string[]
    /** What a set earns per unit of what it measures: base × every tracked measure. */
    experienceBase: number
    isActive: boolean
}

export interface MovementPayload {
    name: string
    description: string | null
    videoUrl: string | null
    movementFamilyId: number
    primaryMuscleId: number
    secondaryMuscleIds: number[]
    equipmentIds: number[]
    tracksReps: boolean
    tracksWeight: boolean
    tracksDuration: boolean
    tracksDistance: boolean
    isUnilateral: boolean
    primaryStat: string
    secondaryStats: string[]
    experienceBase: number | null
}

/** The physical stats a movement can feed, as the back-office words them. */
export const PHYSICAL_STATS = [
    { value: 'strength', label: 'Force' },
    { value: 'endurance', label: 'Endurance' },
    { value: 'agility', label: 'Agilité' },
] as const

/** All six stats, physical then mental — any of them is what a category can feed. */
export const STATS = [
    ...PHYSICAL_STATS,
    { value: 'intelligence', label: 'Intelligence' },
    { value: 'spirit', label: 'Esprit' },
    { value: 'willpower', label: 'Volonté' },
] as const

export function statLabel(stat: string): string {
    return STATS.find((one) => one.value === stat)?.label ?? stat
}

export type Violations = Record<string, string[]>

export const HYDRATION_ICONS = ['glass', 'bottle', 'mug', 'can', 'carafe', 'soda_cup'] as const

export type HydrationIcon = (typeof HYDRATION_ICONS)[number]

export interface HydrationPreset {
    id: number
    icon: string
    volumeInMillilitres: number
}

export interface HydrationPresetPayload {
    icon: string
    volumeInMillilitres: number
}
