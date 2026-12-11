export function replaceTeamSlugInPath(
    pathname: string,
    previousTeamSlug: string,
    nextTeamSlug: string,
): string | null {
    const segments = pathname.split('/');
    const dashboardTeamIndex = segments.length - 2;

    if (
        segments.at(-1) === 'dashboard' &&
        segments[dashboardTeamIndex] === previousTeamSlug
    ) {
        segments[dashboardTeamIndex] = nextTeamSlug;

        return segments.join('/');
    }

    if (
        segments[1] === 'settings' &&
        segments[2] === 'teams' &&
        segments[3] === previousTeamSlug
    ) {
        segments[3] = nextTeamSlug;

        return segments.join('/');
    }

    return null;
}
