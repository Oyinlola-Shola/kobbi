const mockProductImageOrigin = "https://cdn.dummyjson.com/product-images";
const mockPhotographOrigin = "https://picsum.photos/seed";

export function mockProductImageUrl(imagePath: string): string {
  return encodeURI(`${mockProductImageOrigin}/${imagePath}/thumbnail.webp`);
}

export function mockProductGalleryImageUrl(imagePath: string, imageNumber: number): string {
  return encodeURI(`${mockProductImageOrigin}/${imagePath}/${imageNumber}.webp`);
}

export function mockPhotographUrl(seed: string, width: number, height: number): string {
  return `${mockPhotographOrigin}/kobbi-${seed}/${width}/${height}`;
}
