const showcaseImageOrigin = "https://cdn.dummyjson.com/product-images";

function showcaseImageUrl(imagePath: string): string {
  return `${showcaseImageOrigin}/${imagePath}/thumbnail.webp`;
}

export const authenticationShowcaseColumns: string[][] = [
  ["womens-bags/prada-women-bag", "beauty/red-lipstick", "home-decoration/table-lamp", "fragrances/gucci-bloom-eau-de", "groceries/strawberry"],
  ["womens-dresses/dress-pea", "kitchen-accessories/boxed-blender", "beauty/eyeshadow-palette-with-mirror", "sports-accessories/football", "home-decoration/plant-pot"],
  ["mens-shirts/man-plaid-shirt", "fragrances/chanel-coco-noir-eau-de", "furniture/annibale-colombo-sofa", "groceries/honey-jar", "tops/girl-summer-dress"],
].map((column) => column.map(showcaseImageUrl));
