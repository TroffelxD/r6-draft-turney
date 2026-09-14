export function getPlayerRoleSlugs(player) {
    if (!player) {
        return [];
    }

    const explicitRoles = player.eligible_roles?.map(role => role.slug) ?? [];
    const ratingRoles = ['entry', 'flex', 'support', 'igl']
        .map(slug => ({ slug, rating: player.ratings?.[slug] }))
        .filter(role => role.rating !== null && role.rating !== undefined)
        .sort((a, b) => b.rating - a.rating)
        .slice(0, 2)
        .map(role => role.slug);
    const roles = [...explicitRoles, ...ratingRoles];

    if (player.historical_role?.is_igl) {
        roles.push('igl');
    }

    return [...new Set(roles)];
}
