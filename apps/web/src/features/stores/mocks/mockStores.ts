import type { StoreProfile, StoreWordmarkStyle } from "../types/storeTypes";
import { mockPhotographUrl, mockProductGalleryImageUrl } from "@/features/products/mocks/mockImageUrls";

type MockStoreInput = [slug: string, name: string, cardColor: string, pageColor: string, glassColor: string, wordmarkStyle: StoreWordmarkStyle, rating: number | null, reviewCount: number | null];
type MockCollectionInput = [name: string, imageFolder: string, productCategoryFolders: string[]];

function createMockStore([slug, name, cardColor, pageColor, glassColor, wordmarkStyle, rating, reviewCount]: MockStoreInput, collections: MockCollectionInput[]): StoreProfile {
  return {
    slug, name, cardColor, pageColor, glassColor, wordmarkStyle, rating, reviewCount,
    coverImageUrl: mockPhotographUrl(`store-${slug}`, 660, 1004),
    bannerImageUrl: mockPhotographUrl(`banner-${slug}`, 1600, 880),
    collections: collections.map(([collectionName, imageFolder, productCategoryFolders]) => ({
      slug: collectionName.toLowerCase().replace(/[^a-z0-9]+/g, "-"),
      name: collectionName,
      imageUrl: mockProductGalleryImageUrl(imageFolder, 1),
      productCategoryFolders,
    })),
  };
}

export const mockStoreProfiles: StoreProfile[] = [
  createMockStore(["glow-lagos", "Glow Lagos", "rgb(138, 96, 82)", "rgb(229, 205, 196)", "rgb(240, 226, 220)", "serif", 4.7, 24400], [["Makeup", "beauty/red-lipstick", ["beauty"]], ["Skin care", "skin-care/olay-ultra-moisture-shea-butter-body-wash", ["skin-care"]]]),
  createMockStore(["adire-atelier", "ADIRE ATELIER", "rgb(56, 66, 92)", "rgb(206, 211, 224)", "rgb(226, 230, 238)", "spacedCapitals", 4.9, 464500], [["Dresses", "womens-dresses/dress-pea", ["womens-dresses", "tops"]], ["Bags", "womens-bags/blue-women's-handbag", ["womens-bags"]], ["Jewellery", "womens-jewellery/green-crystal-earring", ["womens-jewellery"]]]),
  createMockStore(["eko-kicks", "Eko Kicks", "rgb(66, 66, 70)", "rgb(214, 214, 218)", "rgb(230, 230, 233)", "heavy", 4.8, 652500], [["Men's shoes", "mens-shoes/puma-future-rider-trainers", ["mens-shoes"]], ["Women's shoes", "womens-shoes/golden-shoes-woman", ["womens-shoes"]]]),
  createMockStore(["scent-of-ibadan", "scent of ibadan", "rgb(110, 90, 64)", "rgb(221, 205, 184)", "rgb(236, 225, 211)", "script", 4.6, 210800], [["Fragrances", "fragrances/chanel-coco-noir-eau-de", ["fragrances"]]]),
  createMockStore(["kola-timepieces", "KOLA", "rgb(40, 49, 58)", "rgb(205, 210, 216)", "rgb(224, 228, 232)", "spacedCapitals", 4.5, 31500], [["Men's watches", "mens-watches/brown-leather-belt-watch", ["mens-watches"]], ["Women's watches", "womens-watches/iwc-ingenieur-automatic-steel", ["womens-watches"]]]),
  createMockStore(["shade-house", "shade house", "rgb(93, 107, 79)", "rgb(214, 221, 206)", "rgb(229, 234, 224)", "light", 4.4, 82400], [["Sunglasses", "sunglasses/classic-sun-glasses", ["sunglasses"]]]),
  createMockStore(["tailor-and-thread", "Tailor & Thread", "rgb(74, 59, 49)", "rgb(220, 207, 196)", "rgb(234, 226, 218)", "serif", 4.9, 462800], [["Shirts", "mens-shirts/man-plaid-shirt", ["mens-shirts"]]]),
  createMockStore(["oja-home", "ọjà", "rgb(122, 91, 51)", "rgb(228, 212, 190)", "rgb(240, 230, 216)", "heavy", 4.7, 16000], [["Decor", "home-decoration/table-lamp", ["home-decoration"]]]),
  createMockStore(["lekki-living", "LEKKI LIVING", "rgb(110, 122, 99)", "rgb(216, 222, 210)", "rgb(231, 235, 227)", "spacedCapitals", 4.6, 5700], [["Furniture", "furniture/bedside-table-african-cherry", ["furniture"]]]),
  createMockStore(["abuja-kitchen-co", "abuja kitchen co.", "rgb(62, 58, 54)", "rgb(216, 212, 208)", "rgb(231, 228, 225)", "light", 3.9, 12100], [["Cookware", "kitchen-accessories/carbon-steel-wok", ["kitchen-accessories"]]]),
  createMockStore(["mama-put-pantry", "Mama Put", "rgb(125, 75, 42)", "rgb(232, 210, 192)", "rgb(242, 228, 216)", "script", 4.6, 21200], [["Pantry", "groceries/honey-jar", ["groceries"]]]),
  createMockStore(["ilu-sports", "ÌLÚ SPORTS", "rgb(46, 74, 63)", "rgb(204, 218, 212)", "rgb(224, 233, 229)", "heavy", 4.5, 33800], [["Balls", "sports-accessories/football", ["sports-accessories"]]]),
];
