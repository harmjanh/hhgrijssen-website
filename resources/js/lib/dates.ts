/** Zet '27-12-2026' om naar 'Zondag 27 december' */
export const formatServiceDate = (date: string): string => {
    const [day, month, year] = date.split('-').map(Number);

    if (!day || !month || !year) {
        return date;
    }

    const text = new Date(year, month - 1, day).toLocaleDateString('nl-NL', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    });

    return text.charAt(0).toUpperCase() + text.slice(1);
};

/** Zet '10:00' om naar '10.00' */
export const formatServiceTime = (time: string): string => time.replace(':', '.');

/** Zet een ISO-datum om naar '13 juli 2026' */
export const formatNewsDate = (date: string): string =>
    new Date(date).toLocaleDateString('nl-NL', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        timeZone: 'Europe/Amsterdam',
    });

/**
 * De titel van een dienst is vaak '<voorganger> - <bijzonderheid>'. Geeft alleen
 * de bijzonderheid terug, en niets bij een gewone dienst.
 */
export const serviceOccasion = (title?: string | null, pastor?: string | null): string => {
    if (!title || !pastor) {
        return '';
    }

    const occasion = title.toLowerCase().startsWith(pastor.toLowerCase())
        ? title.slice(pastor.length).replace(/^[\s\-–—:]+/, '')
        : title;

    return occasion.toLowerCase() === 'reguliere dienst' ? '' : occasion;
};
