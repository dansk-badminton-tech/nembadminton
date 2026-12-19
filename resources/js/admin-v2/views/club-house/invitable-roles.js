// The roles in the invitation form, highest first.
const inviteRoles = [
    {label: 'Klub admin', value: 'CLUB_ADMIN', name: 'club-admin'},
    {label: 'Træner', value: 'COACH', name: 'coach'},
    {label: 'Spiller', value: 'PLAYER', name: 'player'},
]

const rank = {
    'super-admin': 3,
    'club-admin': 2,
    'coach': 1,
    'player': 0,
}

/**
 * The roles a User may invite someone to: their own highest role in the
 * Clubhouse and the roles below it. The server enforces the same rule.
 *
 * @param {Array<{name: string}>|undefined} userRoles the User's roles (`me.roles`)
 * @returns {Array<{label: string, value: string}>}
 */
export function invitableRoles(userRoles) {
    const highest = Math.max(-1, ...(userRoles ?? []).map(r => rank[r.name] ?? -1))

    return inviteRoles
        .filter(role => rank[role.name] <= highest)
        .map(({label, value}) => ({label, value}))
}
