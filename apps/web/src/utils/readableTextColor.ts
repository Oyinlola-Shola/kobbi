function parseHexColor(hexColor: string): [number, number, number] | null {
  const match = /^#?([0-9a-f]{6})$/i.exec(hexColor.trim());
  if (!match?.[1]) {
    return null;
  }
  const value = Number.parseInt(match[1], 16);
  return [(value >> 16) & 255, (value >> 8) & 255, value & 255];
}

export function readableTextColor(backgroundHexColor: string): "#000000" | "#ffffff" {
  const channels = parseHexColor(backgroundHexColor);
  if (!channels) {
    return "#ffffff";
  }
  const [red, green, blue] = channels.map((channel) => {
    const normalized = channel / 255;
    return normalized <= 0.03928 ? normalized / 12.92 : ((normalized + 0.055) / 1.055) ** 2.4;
  }) as [number, number, number];
  const luminance = 0.2126 * red + 0.7152 * green + 0.0722 * blue;
  return luminance > 0.4 ? "#000000" : "#ffffff";
}
