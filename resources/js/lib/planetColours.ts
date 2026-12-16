// Illustrative planet colours by temperature band (docs/frontend.md). These
// are rendering choices, not measured colours.

const BAND_COLOURS: Record<string, string> = {
    icy: '#bfe0ff',
    temperate: '#6fb7a4',
    warm: '#d9b47c',
    hot: '#e07a4a',
    ultra_hot: '#ff5a36',
};

export const UNKNOWN_PLANET_COLOUR = '#7d86a3';

export function planetColour(band: string | null | undefined): string {
    return (band && BAND_COLOURS[band]) || UNKNOWN_PLANET_COLOUR;
}
